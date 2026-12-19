"""Recompose des sessions d'examen blanc à partir des questions et sujets existants.

Chaque nouvelle session (21 à 50, en 3 tours de 10) reprend, position par position, une question
(CO/CE) ou une tâche (EE/EO) des examens blancs 1 à 10. Chaque question source sert une seule
fois par tour : chaque tour de 10 sessions utilise toutes les questions des sessions 1 à 10, dans des
combinaisons nouvelles ; deux sessions recomposées ne partagent jamais plus de 6 questions (ni plus
d'une tâche EE/EO). Les sessions d'entraînement (11 à 20) ne sont jamais utilisées, pour
qu'une question d'examen blanc ne soit jamais vue avant en entraînement.

Contrôles : pas deux documents au thème très proche dans une session, 4/6/9/10/6/4 niveaux par session (repris des positions), chaque lettre bonne
réponse 5 à 14 fois, au plus 6 questions d'une même session source, aucune session source
pour 2 tâches EE/EO d'une même nouvelle session.

    python3 -I tools/content/recompose.py            # écrit content/ (résultat stable : graine fixe)
    python3 -I tools/content/recompose.py --check    # vérifie seulement que content/ est à jour
"""
import argparse
import copy
import json
import random
import re
import sys

import numpy as np
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
CONTENT = ROOT / "content"
SESSIONS = CONTENT / "sessions" / "tcf"
MANIFEST = CONTENT / "media" / "co-audio.json"
SOURCES = range(1, 11)
FIRST_NEW = 21
SEED = 2026_12_19
MAX_FROM_ONE_SOURCE = 6
# Tours de recomposition : 3 tours de 10 sessions = sessions 21 à 50 (chaque question source sert une fois par tour).
ROUNDS = 3
SEED_MORE = SEED + 1
MAX_SHARED_ITEMS = 6
MAX_SHARED_TASKS = 1


def load(skill, n):
    return json.loads((SESSIONS / skill / f"session-{n:02d}.json").read_text())


def permutations_for(positions, rng, cost):
    """Pour chaque position, une permutation des sessions sources (perm[p][k] = source de la session k).

    Recherche locale : on échange deux sessions sur une position tant que le coût total baisse,
    jusqu'à zéro (cost(k, choix) = nombre de contrôles non respectés par la session k)."""
    n = len(SOURCES)
    for _ in range(50):
        perm = {p: rng.sample(list(SOURCES), n) for p in positions}

        def c(k):
            return cost(k, {p: perm[p][k] for p in positions})

        costs = [c(k) for k in range(n)]
        for _ in range(20000):
            if sum(costs) == 0:
                return perm
            p = rng.choice(positions)
            a, b = rng.sample(range(n), 2)
            perm[p][a], perm[p][b] = perm[p][b], perm[p][a]
            ca, cb = c(a), c(b)
            if ca + cb <= costs[a] + costs[b]:
                costs[a], costs[b] = ca, cb
            else:
                perm[p][a], perm[p][b] = perm[p][b], perm[p][a]
    raise SystemExit("aucune combinaison ne respecte les contrôles")


def more_rounds(positions, rng, cost, picks, max_shared):
    """Ajoute ROUNDS - 1 tours de 10 sessions (une permutation des sources par position et par tour).

    En plus des contrôles de chaque session, deux sessions recomposées (tous tours confondus)
    ne partagent jamais plus de max_shared questions ou tâches identiques."""
    n = len(SOURCES)
    picks = list(picks)
    for _ in range(ROUNDS - 1):
        for _attempt in range(50):
            perm = {p: rng.sample(list(SOURCES), n) for p in positions}
            prev = np.array([[c[p] for p in positions] for c in picks], dtype=np.int16).reshape(-1, len(positions))
            cur = np.array([[perm[p][k] for p in positions] for k in range(n)], dtype=np.int16)

            def local(k):
                return cost(k, dict(zip(positions, cur[k].tolist())))

            def shared(k):
                others = np.vstack([prev, np.delete(cur, k, axis=0)])
                return int(np.maximum(0, (others == cur[k]).sum(1) - max_shared).sum())

            costs = [local(k) + shared(k) for k in range(n)]
            for _ in range(20000):
                if sum(costs) == 0:
                    break
                i = rng.randrange(len(positions))
                a, b = rng.sample(range(n), 2)
                cur[[a, b], i] = cur[[b, a], i]
                new = [local(k) + shared(k) for k in range(n)]
                if sum(new) <= sum(costs):
                    costs = new
                else:
                    cur[[a, b], i] = cur[[b, a], i]
            if sum(costs) == 0:
                picks += [dict(zip(positions, row.tolist())) for row in cur]
                break
        else:
            raise SystemExit("aucune combinaison ne respecte les contrôles (tours suivants)")
    return picks


def lexicon(item):
    doc = item.get("document") or {}
    text = " ".join(filter(None, [doc.get("text"), (doc.get("image") or {}).get("description"),
                                  (item.get("audio") or {}).get("transcript")]))
    return {w.lower() for w in re.findall(r"[A-Za-zÀ-ÿ]{6,}", text)}


def similar_pairs(items):
    """Couples de documents au thème très proche (ex. deux bulletins météo), à ne pas réunir."""
    lex = {key: lexicon(it) for key, it in items.items()}
    freq = Counter(w for words in lex.values() for w in words)
    common = {w for w, c in freq.items() if c > len(lex) * 0.05}
    lex = {k: v - common for k, v in lex.items()}
    pairs = set()
    keys = sorted(lex)
    for i, a in enumerate(keys):
        for b in keys[i + 1:]:
            shared = lex[a] & lex[b]
            if len(shared) >= 4 and len(shared) >= 0.4 * min(len(lex[a]), len(lex[b])):
                pairs.add((a, b))
    return pairs


def header(src, skill, number):
    data = {k: copy.deepcopy(v) for k, v in src.items() if k not in ("items", "tasks")}
    data.update(id=f"tcf-{skill}-s{number:02d}", number=number, title=f"Session {number:02d}", modes=["examen_blanc"])
    if "calibration" in data:
        data["calibration"]["difficulty_rank"] = number
    data["recomposed_from"] = []
    return data


def mcq(skill, rng, rng_more, manifest):
    src = {n: load(skill, n) for n in SOURCES}
    by_pos = {n: {it["position"]: it for it in src[n]["items"]} for n in SOURCES}
    positions = sorted(by_pos[1])
    close = similar_pairs({(s, p): by_pos[s][p] for s in SOURCES for p in positions})

    def cost(k, choice):
        letters = Counter(by_pos[s][p]["answer"] for p, s in choice.items())
        bad = sum(max(0, 5 - letters.get(l, 0), letters.get(l, 0) - 14) for l in "ABCD")
        bad += sum(max(0, v - MAX_FROM_ONE_SOURCE) for v in Counter(choice.values()).values())
        picked = sorted((s, p) for p, s in choice.items())
        return bad + sum((a, b) in close for i, a in enumerate(picked) for b in picked[i + 1:])

    perm = permutations_for(positions, rng, cost)
    picks = [{p: perm[p][k] for p in positions} for k in range(len(SOURCES))]
    return lambda: build_mcq(skill, src, by_pos, positions, more_rounds(positions, rng_more, cost, picks, MAX_SHARED_ITEMS), manifest)


def build_mcq(skill, src, by_pos, positions, picks, manifest):
    out = {}
    for k, choice in enumerate(picks):
        number = FIRST_NEW + k
        data = header(src[1], skill, number)
        items = []
        for p in positions:
            item = copy.deepcopy(by_pos[choice[p]][p])
            old = item["id"]
            item["id"] = f"tcf-{skill}-s{number:02d}-q{p:02d}"
            item["source_id"] = old
            items.append(item)
            if skill == "co" and old in manifest["items"]:
                manifest["items"][item["id"]] = dict(manifest["items"][old], source=old)
        data["recomposed_from"] = sorted(set(choice.values()))
        data["items"] = items
        out[number] = data
    return out


def tasks(skill, rng, rng_more):
    src = {n: load(skill, n) for n in SOURCES}
    nos = [1, 2, 3]

    def cost(k, choice):
        return 3 - len(set(choice.values()))

    perm = permutations_for(nos, rng, cost)
    picks = [{t: perm[t][k] for t in nos} for k in range(len(SOURCES))]
    return lambda: build_tasks(skill, src, nos, more_rounds(nos, rng_more, cost, picks, MAX_SHARED_TASKS))


def build_tasks(skill, src, nos, picks):
    out = {}
    for k, choice in enumerate(picks):
        number = FIRST_NEW + k
        data = header(src[1], skill, number)
        data["rubric"] = copy.deepcopy(src[choice[1]]["rubric"])
        lst = []
        for t in nos:
            task = copy.deepcopy(next(x for x in src[choice[t]]["tasks"] if x["task_no"] == t))
            task["source_id"] = task["id"]
            task["id"] = f"tcf-{skill}-s{number:02d}-t{t}"
            lst.append(task)
        data["recomposed_from"] = [choice[t] for t in nos]
        data["tasks"] = lst
        out[number] = data
    return out


def dump(data):
    return json.dumps(data, ensure_ascii=False, indent=2) + "\n"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--check", action="store_true")
    args = ap.parse_args()
    # Premier tour avec la graine d'origine (sessions 21 à 30 inchangées), tours suivants avec SEED_MORE.
    rng, rng_more = random.Random(SEED), random.Random(SEED_MORE)
    manifest = json.loads(MANIFEST.read_text())
    builders = {skill: mcq(skill, rng, rng_more, manifest) for skill in ("ce", "co")}
    builders |= {skill: tasks(skill, rng, rng_more) for skill in ("ee", "eo")}
    files = {}
    for skill, build in builders.items():
        for n, data in build().items():
            files[SESSIONS / skill / f"session-{n:02d}.json"] = dump(data)
    manifest["items"] = dict(sorted(manifest["items"].items()))
    files[MANIFEST] = json.dumps(manifest, ensure_ascii=False, indent=1) + "\n"
    index_path = SESSIONS / "index.json"
    index = json.loads(index_path.read_text())
    for skill in ("CE", "CO", "EE", "EO"):
        names = sorted({*index["epreuves"][skill], *(f"{skill.lower()}/session-{FIRST_NEW + k:02d}.json" for k in range(ROUNDS * len(SOURCES)))})
        index["epreuves"][skill] = names
    files[index_path] = json.dumps(index, ensure_ascii=False, indent=2) + "\n"

    stale = [p for p, text in files.items() if not p.exists() or p.read_text() != text]
    if args.check:
        for p in stale:
            print(f"pas à jour : {p.relative_to(ROOT)}")
        return 1 if stale else 0
    for p in stale:
        p.write_text(files[p])
    print(f"{len(stale)} fichier(s) écrit(s)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
