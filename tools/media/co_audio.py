#!/usr/bin/env python3
"""Génère les fichiers audio de la CO à partir des scripts de content/ (synthèse vocale Piper, hors ligne).

Usage : python3 tools/media/co_audio.py [--sessions 1,2] [--force]
Prérequis : bash tools/media/setup-tts.sh ; pip install numpy num2words ; ffmpeg avec rubberband.

Pour chaque question, les répliques sont synthétisées voix par voix (F1, F2, H1, H2, N), assemblées
avec des silences naturels, un fond sonore discret pour les lieux publics et un filtre « radio »,
puis encodées en AAC mono (m4a). Les durées réelles sont écrites dans content/media/co-audio.json,
que `php artisan content:import` lit. Contenu toujours original : rien n'est copié d'un vrai sujet.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import subprocess
import sys
import tempfile
from pathlib import Path

import numpy as np
from num2words import num2words

ROOT = Path(__file__).resolve().parents[2]
CONTENT = ROOT / "content" / "sessions" / "tcf" / "co"
OUT = ROOT / "backend" / "public" / "media"
MANIFEST = ROOT / "content" / "media" / "co-audio.json"
CACHE = Path(os.environ.get("TTS_CACHE", Path.home() / ".cache" / "cap7-tts"))
SR = 24000
ENGINE = "piper-2023.11.14-2"

# Voix de base et retouches (demi-tons, tempo) pour distinguer les interlocuteurs.
VOICES = {
    "N": {"model": "fr-siwis-medium", "semitones": 0.0, "tempo": 0.97, "length": 1.0},
    "F1": {"model": "fr-siwis-medium", "semitones": -1.5, "tempo": 1.0, "length": 1.0},
    "F2": {"model": "fr-siwis-medium", "semitones": 2.0, "tempo": 1.06, "length": 0.95},
    "H1": {"model": "fr-gilles-low", "semitones": 0.0, "tempo": 1.0, "length": 1.0},
    "H2": {"model": "fr-mls_1840-low", "semitones": 1.5, "tempo": 1.05, "length": 0.95},
}
PUBLIC_PLACES = {
    "aéroport", "gare", "métro", "train", "avion", "magasin", "centre commercial", "supermarché",
    "commerce", "musée", "stade", "piscine", "hôpital", "école", "université",
}


def normalize(text: str) -> str:
    """Rend le texte lisible par la synthèse : heures, prix, ordinaux, ponctuation typographique."""
    t = text.replace("«", "").replace("»", "").replace("…", "...").replace(" ", " ").replace("\xa0", " ")
    t = re.sub(r"\b(\d{1,2}) ?h ?(\d{2})\b", lambda m: f"{m[1]} heures {int(m[2])}", t)
    t = re.sub(r"\b(\d{1,2}) ?h\b", lambda m: f"{m[1]} heures", t)
    t = re.sub(r"\b1 heures\b", "une heure", t)
    t = re.sub(r"\b(\d+),(\d{2}) ?\$", lambda m: f"{m[1]} dollars {int(m[2])}", t)
    t = re.sub(r"\b(\d+) ?\$", r"\1 dollars", t)
    t = re.sub(r"\b1 dollars\b", "un dollar", t)
    t = re.sub(r"\b1er\b", "premier", t)
    t = re.sub(r"\b1re\b", "première", t)
    t = re.sub(r"\b(\d+)e\b", lambda m: num2words(int(m[1]), lang="fr", to="ordinal"), t)
    t = re.sub(r"\s+", " ", t).strip()
    # Les propositions lues (« A. L'homme… ») : une virgule évite que la lettre soit avalée.
    t = re.sub(r"^([ABCD])\. ", r"\1, ", t)
    return t


def run(cmd: list[str], **kw) -> subprocess.CompletedProcess:
    return subprocess.run(cmd, check=True, capture_output=True, **kw)


def read_pcm(path: Path, voice: dict) -> np.ndarray:
    """Charge un wav Piper, applique hauteur et tempo, rééchantillonne à SR (float32 mono)."""
    filters = []
    if voice["semitones"] or voice["tempo"] != 1.0:
        pitch = 2 ** (voice["semitones"] / 12)
        filters.append(f"rubberband=pitch={pitch:.4f}:tempo={voice['tempo']:.3f}:formant=preserved")
    filters.append(f"aresample={SR}")
    out = run(["ffmpeg", "-v", "error", "-i", str(path), "-af", ",".join(filters), "-ac", "1", "-f", "f32le", "-"]).stdout
    x = np.frombuffer(out, np.float32).copy()
    # Coupe les silences de bord produits par Piper, pour maîtriser les pauses nous-mêmes.
    idx = np.where(np.abs(x) > 0.01)[0]
    x = x[max(0, idx[0] - 240): idx[-1] + 480] if len(idx) else x
    # Même niveau sonore pour toutes les voix (RMS des passages parlés).
    voiced = x[np.abs(x) > 0.02]
    rms = float(np.sqrt(np.mean(voiced**2))) if len(voiced) else 0.0
    return (x * (0.12 / rms)).astype(np.float32) if rms > 0 else x


def synthesize(lines: dict[str, list[tuple[str, str]]], work: Path) -> None:
    """lines[voix] = [(texte, fichier)] : un seul chargement de modèle par voix."""
    piper = CACHE / "piper" / "piper"
    for name, todo in lines.items():
        if not todo:
            continue
        v = VOICES[name]
        payload = "\n".join(json.dumps({"text": t, "output_file": str(work / f)}, ensure_ascii=False) for t, f in todo)
        run([
            str(piper), "-m", str(CACHE / "voices" / f"{v['model']}.onnx"), "--json-input",
            "--length_scale", str(v["length"]), "--sentence_silence", "0.25", "-q",
        ], input=payload.encode(), cwd=CACHE / "piper")


def silence(seconds: float) -> np.ndarray:
    return np.zeros(int(seconds * SR), np.float32)


def chime() -> np.ndarray:
    """Carillon d'annonce (trois notes douces), synthétisé : aucun son externe."""
    out = []
    for f in (659.25, 523.25, 392.0):
        t = np.arange(int(0.45 * SR)) / SR
        out.append(0.18 * np.sin(2 * np.pi * f * t) * np.exp(-t * 6))
    return np.concatenate(out + [silence(0.35)]).astype(np.float32)


def ambience(n: int, seed: int) -> np.ndarray:
    """Brouhaha de fond très discret (bruit rose filtré), seulement pour les lieux publics."""
    rng = np.random.default_rng(seed)
    white = rng.standard_normal(n + SR)
    spectrum = np.fft.rfft(white)
    freqs = np.fft.rfftfreq(len(white), 1 / SR)
    spectrum *= 1 / np.sqrt(np.maximum(freqs, 60))
    spectrum[freqs > 3500] *= 0.2
    noise = np.fft.irfft(spectrum)[:n]
    return (noise / (np.abs(noise).max() + 1e-9) * 0.025).astype(np.float32)


def radio(x: np.ndarray) -> np.ndarray:
    """Bande passante réduite d'un poste de radio."""
    spectrum = np.fft.rfft(x)
    freqs = np.fft.rfftfreq(len(x), 1 / SR)
    spectrum[(freqs < 180) | (freqs > 5500)] *= 0.08
    return np.fft.irfft(spectrum, len(x)).astype(np.float32)


def assemble(item: dict, clips: list[np.ndarray]) -> np.ndarray:
    audio = item["audio"]
    script = audio["script"]
    ambiance = audio.get("ambiance")
    # Partie « document » (répliques) puis partie « question » lue par le narrateur, s'il y en a une.
    split = len(script)
    if item.get("choices_spoken") and any(l["voix"] != "N" for l in script):
        while split > 0 and script[split - 1]["voix"] == "N":
            split -= 1
    doc, quest = [], []
    for i, (line, clip) in enumerate(zip(script, clips)):
        target = doc if i < split else quest
        if target:
            prev = script[i - 1]["voix"]
            target.append(silence(0.7 if target is quest else (0.35 if prev != line["voix"] else 0.25)))
        target.append(clip)
    document = np.concatenate(doc) if doc else np.zeros(0, np.float32)
    if ambiance == "radio":
        document = radio(document)
    if ambiance in PUBLIC_PLACES and len(document):
        document = document + ambience(len(document), int(hashlib.md5(item["id"].encode()).hexdigest()[:8], 16))
        if script[0]["voix"] == "N":
            document = np.concatenate([chime(), document])
    parts = [silence(0.5), document]
    if quest:
        parts += [silence(1.1), np.concatenate(quest)]
    parts.append(silence(0.6))
    x = np.concatenate(parts)
    peak = np.abs(x).max()
    return (x / peak * 0.89).astype(np.float32) if peak > 0 else x


def encode(x: np.ndarray, dest: Path) -> None:
    dest.parent.mkdir(parents=True, exist_ok=True)
    run([
        "ffmpeg", "-v", "error", "-y", "-f", "f32le", "-ar", str(SR), "-ac", "1", "-i", "-",
        "-c:a", "aac", "-b:a", "40k", "-movflags", "+faststart", str(dest),
    ], input=x.tobytes())


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--sessions", help="numéros séparés par des virgules (défaut : toutes)")
    ap.add_argument("--force", action="store_true", help="régénère même si le script n'a pas changé")
    args = ap.parse_args()
    wanted = {int(s) for s in args.sessions.split(",")} if args.sessions else None

    manifest = json.loads(MANIFEST.read_text()) if MANIFEST.exists() else {"engine": ENGINE, "items": {}}
    files = sorted(CONTENT.glob("session-*.json"))
    for path in files:
        session = json.loads(path.read_text())
        if wanted and session["number"] not in wanted:
            continue
        todo = []
        for item in session["items"]:
            audio = item["audio"]
            digest = hashlib.sha256(json.dumps([audio["script"], audio.get("ambiance"), VOICES], ensure_ascii=False).encode()).hexdigest()[:16]
            dest = OUT / audio["file"]
            known = manifest["items"].get(item["id"])
            if not args.force and dest.exists() and known and known.get("hash") == digest:
                continue
            todo.append((item, digest, dest))
        if not todo:
            print(f"session {session['number']:02d} : à jour")
            continue
        with tempfile.TemporaryDirectory() as tmp:
            work = Path(tmp)
            lines: dict[str, list[tuple[str, str]]] = {k: [] for k in VOICES}
            for item, _, _ in todo:
                for i, line in enumerate(item["audio"]["script"]):
                    lines[line["voix"]].append((normalize(line["texte"]), f"{item['id']}-{i:02d}.wav"))
            synthesize(lines, work)
            for item, digest, dest in todo:
                clips = [read_pcm(work / f"{item['id']}-{i:02d}.wav", VOICES[l["voix"]]) for i, l in enumerate(item["audio"]["script"])]
                x = assemble(item, clips)
                encode(x, dest)
                manifest["items"][item["id"]] = {"seconds": round(len(x) / SR, 1), "hash": digest}
        print(f"session {session['number']:02d} : {len(todo)} fichiers")
        manifest["engine"] = ENGINE
        manifest["items"] = dict(sorted(manifest["items"].items()))
        MANIFEST.parent.mkdir(parents=True, exist_ok=True)
        MANIFEST.write_text(json.dumps(manifest, ensure_ascii=False, indent=1) + "\n")
    return 0


if __name__ == "__main__":
    sys.exit(main())
