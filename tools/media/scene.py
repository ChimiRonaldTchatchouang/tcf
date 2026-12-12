"""Petite bibliothèque d'illustrations vectorielles (SVG) pour les questions à image de la CO.

Style plat Cap7 : aplats, formes arrondies, pas de contour, pas de texte. Les personnages sont des
silhouettes articulées (angles en degrés : 0 = vers le bas, 90 = vers la droite, -90 = vers la gauche,
180 = vers le haut), ce qui permet de composer chaque scène en quelques lignes.
"""

from __future__ import annotations

import math
import random

W, H = 800, 560

# Palette (charte Cap7 + teintes de décor douces).
INK = "#1D1D1F"
ACCENT = "#2350E6"
VIOLET = "#6B4EF0"
SUN = "#F4B740"
GREEN = "#167A46"
RED = "#D7263D"
TEAL = "#0F8B8D"
ORANGE = "#E67E22"
BEIGE = "#D9C7A7"
GRAY = "#8E8E93"
LIGHT = "#F5F5F7"
WHITE = "#FFFFFF"
NAVY = "#24324F"
BROWN = "#7A5230"
WOOD = "#B9875A"
WOOD_DARK = "#8C6239"
SKY = "#DCE6FF"
SKY_GRAY = "#C9D1DE"
GRASS = "#9CCB7A"
GRASS_DARK = "#7DB35E"
WALL = "#EFE8DC"
WALL_BLUE = "#E3EAF5"
FLOOR = "#D6C4A8"
STREET = "#B9BEC6"
SIDEWALK = "#D5D8DD"
SNOW = "#FFFFFF"
WATER = "#7FB8E6"

SKIN = ["#6B3E1E", "#8D5524", "#A0662F", "#C68642", "#E0AC69", "#F1C27D"]
HAIR_BLACK = "#1D1D1F"
HAIR_BROWN = "#4A3020"
HAIR_GRAY = "#C7C7CC"
HAIR_BLOND = "#C9A35B"


def shade(color: str, f: float) -> str:
    """Assombrit (f < 1) ou éclaircit (f > 1) une couleur hexadécimale."""
    c = color.lstrip("#")
    r, g, b = (int(c[i:i + 2], 16) for i in (0, 2, 4))
    if f <= 1:
        r, g, b = (int(v * f) for v in (r, g, b))
    else:
        r, g, b = (int(v + (255 - v) * (f - 1)) for v in (r, g, b))
    return f"#{r:02X}{g:02X}{b:02X}"


def vec(angle: float, length: float) -> tuple[float, float]:
    a = math.radians(angle)
    return math.sin(a) * length, math.cos(a) * length


def P(x: float, y: float) -> str:
    return f"{x:.1f},{y:.1f}"


# --- Primitives ---------------------------------------------------------------------------------

def rect(x, y, w, h, fill, r=0, extra=""):
    return f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" rx="{r}" fill="{fill}" {extra}/>'


def circle(x, y, r, fill, extra=""):
    return f'<circle cx="{x:.1f}" cy="{y:.1f}" r="{r:.1f}" fill="{fill}" {extra}/>'


def ellipse(x, y, rx, ry, fill, extra=""):
    return f'<ellipse cx="{x:.1f}" cy="{y:.1f}" rx="{rx:.1f}" ry="{ry:.1f}" fill="{fill}" {extra}/>'


def line(points, color, width, extra=""):
    pts = " ".join(P(*p) for p in points)
    return f'<polyline points="{pts}" fill="none" stroke="{color}" stroke-width="{width:.1f}" stroke-linecap="round" stroke-linejoin="round" {extra}/>'


def poly(points, fill, extra=""):
    pts = " ".join(P(*p) for p in points)
    return f'<polygon points="{pts}" fill="{fill}" {extra}/>'


def path(d, fill="none", stroke=None, width=0, extra=""):
    s = f' stroke="{stroke}" stroke-width="{width}" stroke-linecap="round" stroke-linejoin="round"' if stroke else ""
    return f'<path d="{d}" fill="{fill}"{s} {extra}/>'


def group(items, transform=""):
    t = f' transform="{transform}"' if transform else ""
    return f"<g{t}>" + "".join(items) + "</g>"


def svg(items) -> str:
    body = "".join(items)
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">{body}</svg>'


# --- Personnage articulé ------------------------------------------------------------------------

class Person:
    """Silhouette articulée. Les angles des membres sont absolus (voir l'en-tête du module).

    hip : position du bassin. arms/legs : {'l': (haut, bas), 'r': (haut, bas)}.
    face : -1 regarde à gauche, 0 de face, 1 à droite. Les points utiles (mains, tête…) sont
    disponibles après draw() dans self.at.
    """

    def __init__(self, x, y, s=1.0, skin=SKIN[1], hair=HAIR_BLACK, style="short", top=ACCENT, bottom=NAVY,
                 lean=0.0, arms=None, legs=None, face=0, child=False, skirt=False, eyes="open", shoes=INK,
                 sleeves="long", hat=None, coat=False, apron=None, back=False):
        self.x, self.y, self.s = x, y, s
        self.skin, self.hair, self.style = skin, hair, style
        self.top, self.bottom, self.lean = top, bottom, lean
        self.arms = arms or {"l": (-12, -6), "r": (12, 6)}
        self.legs = legs or {"l": (-5, 0), "r": (5, 0)}
        self.face, self.child, self.skirt, self.eyes = face, child, skirt, eyes
        self.shoes, self.sleeves, self.hat, self.coat, self.apron, self.back = shoes, sleeves, hat, coat, apron, back
        self.at: dict[str, tuple[float, float]] = {}

    def _limb(self, start, angles, lengths):
        l1, l2 = lengths
        if angles[0] == "to":
            # Cinématique inverse à deux segments : la main (ou le pied) va au point visé.
            _, tx, ty, bend = (*angles, 1)[:4] if len(angles) == 3 else angles
            dx, dy = tx - start[0], ty - start[1]
            d = min(math.hypot(dx, dy), l1 + l2 - 0.01)
            base = math.degrees(math.atan2(dx, dy))
            cos_a = max(-1.0, min(1.0, (l1 * l1 + d * d - l2 * l2) / (2 * l1 * d)))
            a1 = base + bend * math.degrees(math.acos(cos_a))
            mid = (start[0] + vec(a1, l1)[0], start[1] + vec(a1, l1)[1])
            a2 = math.degrees(math.atan2(tx - mid[0], ty - mid[1]))
            end = (mid[0] + vec(a2, l2)[0], mid[1] + vec(a2, l2)[1])
            return mid, end
        a1, a2 = angles
        dx, dy = vec(a1, l1)
        mid = (start[0] + dx, start[1] + dy)
        dx, dy = vec(a2, l2)
        end = (mid[0] + dx, mid[1] + dy)
        return mid, end

    def draw(self) -> str:
        s = self.s * (0.62 if self.child else 1.0)
        head_r = 16 * s * (1.35 if self.child else 1.0)
        torso = 62 * s
        thigh, shin = 38 * s, 36 * s
        upper, fore = 30 * s, 28 * s
        limb_w = 14 * s
        hip = (self.x, self.y)
        dx, dy = vec(180 + self.lean, torso)
        shoulder = (hip[0] + dx, hip[1] + dy)
        dx, dy = vec(180 + self.lean, 10 * s + head_r)
        head = (shoulder[0] + dx, shoulder[1] + dy)
        out = []

        leg_l = self._limb((hip[0] - 7 * s, hip[1]), self.legs["l"], (thigh, shin))
        leg_r = self._limb((hip[0] + 7 * s, hip[1]), self.legs["r"], (thigh, shin))
        arm_l = self._limb((shoulder[0] - 13 * s, shoulder[1] + 6 * s), self.arms["l"], (upper, fore))
        arm_r = self._limb((shoulder[0] + 13 * s, shoulder[1] + 6 * s), self.arms["r"], (upper, fore))

        sleeve = self.top if not self.coat else shade(self.top, 0.9)

        def leg(start, lm, color):
            mid, end = lm
            parts = [line([start, mid, end], color, limb_w + 2 * s)]
            # Chaussure : petit ovale au bout du tibia, orienté vers l'avant.
            fx = 1 if self.face >= 0 else -1
            parts.append(ellipse(end[0] + fx * 5 * s, end[1] + 2 * s, 10 * s, 5.5 * s, self.shoes))
            return "".join(parts)

        def arm(start, lm, color):
            mid, end = lm
            if self.sleeves == "short":
                cuff = (start[0] + (mid[0] - start[0]) * 0.7, start[1] + (mid[1] - start[1]) * 0.7)
                parts = [line([start, mid, end], self.skin, limb_w * 0.8), line([start, cuff], color, limb_w)]
            else:
                parts = [line([start, mid, end], color, limb_w)]
            parts.append(circle(end[0], end[1], 6.5 * s, self.skin))
            return "".join(parts)

        back_leg_color = shade(self.bottom, 0.82)
        back_arm_color = shade(sleeve, 0.82)
        # Membres « du fond » : gauche si le personnage regarde à droite, et inversement.
        far_leg, near_leg = (leg_l, leg_r) if self.face >= 0 else (leg_r, leg_l)
        far_start, near_start = ((hip[0] - 7 * s, hip[1]), (hip[0] + 7 * s, hip[1])) if self.face >= 0 else ((hip[0] + 7 * s, hip[1]), (hip[0] - 7 * s, hip[1]))
        far_arm, near_arm = (arm_l, arm_r) if self.face >= 0 else (arm_r, arm_l)
        fa_start = (shoulder[0] - 13 * s, shoulder[1] + 6 * s) if self.face >= 0 else (shoulder[0] + 13 * s, shoulder[1] + 6 * s)
        na_start = (shoulder[0] + 13 * s, shoulder[1] + 6 * s) if self.face >= 0 else (shoulder[0] - 13 * s, shoulder[1] + 6 * s)

        out.append(arm(fa_start, far_arm, back_arm_color))
        if not self.skirt:
            out.append(leg(far_start, far_leg, back_leg_color))
        else:
            out.append(leg(far_start, far_leg, self.skin))

        # Torse (et jupe éventuelle).
        if self.skirt:
            sx = hip[0]
            out.append(poly([(sx - 16 * s, hip[1] - 8 * s), (sx + 16 * s, hip[1] - 8 * s), (sx + 24 * s, hip[1] + 30 * s), (sx - 24 * s, hip[1] + 30 * s)], self.bottom))
        out.append(line([(hip[0], hip[1] - 4 * s), (shoulder[0], shoulder[1] + 8 * s)], self.top, 34 * s))
        if not self.skirt:
            out.append(line([(hip[0] - 7 * s, hip[1]), (hip[0] + 7 * s, hip[1])], self.bottom, 18 * s))
        if self.coat:
            out.append(line([(hip[0], hip[1] + 6 * s), (shoulder[0], shoulder[1] + 8 * s)], self.top, 38 * s))
        if self.apron:
            ax, ay = hip[0] + (shoulder[0] - hip[0]) * 0.5, hip[1] + (shoulder[1] - hip[1]) * 0.5
            out.append(rect(ax - 13 * s, ay - 14 * s, 26 * s, 48 * s, self.apron, r=4 * s))
        out.append(leg(near_start, near_leg, self.bottom if not self.skirt else self.skin))
        if self.skirt:
            sx = hip[0]
            out.append(poly([(sx - 16 * s, hip[1] - 8 * s), (sx + 16 * s, hip[1] - 8 * s), (sx + 24 * s, hip[1] + 30 * s), (sx - 24 * s, hip[1] + 30 * s)], self.bottom))

        # Cou et tête.
        out.append(line([(shoulder[0], shoulder[1] + 4 * s), head], self.skin, 10 * s))
        out.append(self._hair_back(head, head_r))
        out.append(circle(head[0], head[1], head_r, self.skin))
        if not self.back:
            out.append(self._face(head, head_r, s))
        out.append(self._hair_front(head, head_r))
        if self.back and self.style not in ("bald",):
            out.append(circle(head[0], head[1] - head_r * 0.05, head_r * 0.98, self.hair))
        if self.hat:
            out.append(self._hat(head, head_r))
        out.append(arm(na_start, near_arm, sleeve))

        self.at = {
            "head": head, "shoulder": shoulder, "hip": hip, "head_r": head_r,
            "hand_l": arm_l[1], "hand_r": arm_r[1], "elbow_l": arm_l[0], "elbow_r": arm_r[0],
            "foot_l": leg_l[1], "foot_r": leg_r[1], "knee_l": leg_l[0], "knee_r": leg_r[0],
        }
        return "".join(out)

    def _face(self, head, r, s):
        fx = self.face * r * 0.35
        ex, ey = head[0] + fx, head[1] - r * 0.05
        gap = r * (0.38 if self.face == 0 else 0.3)
        out = []
        for i, dx in enumerate((-gap, gap)):
            if self.face != 0 and i == (0 if self.face > 0 else 1):
                dx *= 0.6
            if self.eyes == "closed":
                out.append(path(f"M{ex + dx - 3 * s},{ey} q{3 * s},{3 * s} {6 * s},0", stroke=INK, width=1.8 * s))
            else:
                out.append(circle(ex + dx, ey, 2.1 * s * (1.2 if self.child else 1), INK))
        # Sourire discret.
        mx = head[0] + self.face * r * 0.4
        out.append(path(f"M{mx - 4 * s},{head[1] + r * 0.42} q{4 * s},{3 * s} {8 * s},0", stroke=shade(self.skin, 0.6), width=1.8 * s))
        return "".join(out)

    def _hair_back(self, head, r):
        x, y = head
        if self.style == "long":
            return path(f"M{x - r * 1.05},{y} q0,{r * 1.9} {r * 0.35},{r * 2.0} h{r * 1.4} q{r * 0.35},-{r * 0.1} {r * 0.35},-{r * 2.0} z", fill=self.hair)
        if self.style == "bun":
            return circle(x + (-r * 0.9 if self.face > 0 else r * 0.9 if self.face < 0 else 0), y - r * (0.5 if self.face else 1.05), r * 0.5, self.hair)
        if self.style == "braids":
            return "".join(line([(x + dx * r, y), (x + dx * r * 1.1, y + r * 1.6)], self.hair, r * 0.32) for dx in (-0.85, 0.85))
        return ""

    def _hair_front(self, head, r):
        x, y = head
        h = self.hair
        if self.style in ("short", "long", "bun", "braids"):
            tilt = self.face * r * 0.25
            return path(f"M{x - r * 1.02},{y + r * 0.05} a{r * 1.02},{r * 1.02} 0 0 1 {r * 2.04},0 q{-r * 0.9 + tilt},-{r * 0.55} {-r * 2.04},0 z", fill=h)
        if self.style == "curly":
            return "".join(circle(x + r * math.cos(a), y - r * 0.15 + r * math.sin(a) * 0.9, r * 0.42, h) for a in [math.radians(d) for d in range(190, 351, 32)])
        if self.style == "bald":
            return path(f"M{x - r},{y + r * 0.1} a{r},{r} 0 0 1 {r * 0.3},{-r * 0.5}", stroke=h, width=r * 0.35)
        return ""

    def _hat(self, head, r):
        x, y = head
        kind, color = self.hat
        if kind == "tuque":
            return path(f"M{x - r * 1.05},{y - r * 0.1} a{r * 1.05},{r * 1.1} 0 0 1 {r * 2.1},0 z", fill=color) + circle(x, y - r * 1.15, r * 0.3, WHITE) + rect(x - r * 1.1, y - r * 0.3, r * 2.2, r * 0.35, shade(color, 0.85), r=r * 0.15)
        if kind == "helmet":
            return path(f"M{x - r * 1.15},{y - r * 0.05} a{r * 1.15},{r * 1.15} 0 0 1 {r * 2.3},0 z", fill=color) + rect(x - r * 1.2, y - r * 0.12, r * 2.4, r * 0.22, shade(color, 0.8), r=r * 0.1)
        if kind == "cap":
            d = 1 if self.face >= 0 else -1
            return path(f"M{x - r},{y - r * 0.2} a{r},{r} 0 0 1 {r * 2},0 z", fill=color) + rect(x + (0 if d > 0 else -r * 1.7), y - r * 0.3, r * 1.7, r * 0.25, shade(color, 0.8), r=r * 0.1)
        if kind == "swim":
            return path(f"M{x - r * 1.05},{y + r * 0.1} a{r * 1.05},{r * 1.05} 0 0 1 {r * 2.1},0 z", fill=color)
        if kind == "chef":
            return rect(x - r * 0.8, y - r * 1.9, r * 1.6, r * 1.1, WHITE, r=r * 0.4) + rect(x - r * 0.95, y - r * 1.0, r * 1.9, r * 0.35, LIGHT, r=r * 0.1)
        return ""


# --- Décors ------------------------------------------------------------------------------------

def bg_outdoor(ground=GRASS, sky=SKY, horizon=360):
    return rect(0, 0, W, horizon, sky) + rect(0, horizon, W, H - horizon, ground)


def bg_indoor(wall=WALL, floor=FLOOR, horizon=400):
    return rect(0, 0, W, horizon, wall) + rect(0, horizon, W, H - horizon, floor) + rect(0, horizon - 6, W, 6, shade(wall, 0.9))


def tree(x, y, s=1.0, leaves=GRASS_DARK, trunk=BROWN):
    return (rect(x - 9 * s, y - 90 * s, 18 * s, 90 * s, trunk, r=4)
            + circle(x, y - 120 * s, 50 * s, leaves) + circle(x - 35 * s, y - 95 * s, 34 * s, leaves)
            + circle(x + 35 * s, y - 95 * s, 34 * s, leaves))


def pine(x, y, s=1.0, color="#3F7D5A", snow=False):
    out = rect(x - 7 * s, y - 25 * s, 14 * s, 25 * s, BROWN)
    for i, w in enumerate((60, 48, 34)):
        top = y - 25 * s - i * 38 * s
        out += poly([(x - w * s, top), (x + w * s, top), (x, top - 62 * s)], color)
        if snow:
            out += poly([(x - w * 0.45 * s, top - 34 * s), (x + w * 0.45 * s, top - 34 * s), (x, top - 62 * s)], WHITE)
    return out


def house(x, y, s=1.0, wall="#E8D3B0", roof=RED):
    return (rect(x, y - 150 * s, 200 * s, 150 * s, wall)
            + poly([(x - 18 * s, y - 150 * s), (x + 218 * s, y - 150 * s), (x + 100 * s, y - 230 * s)], roof)
            + rect(x + 80 * s, y - 90 * s, 44 * s, 90 * s, BROWN, r=3)
            + rect(x + 22 * s, y - 120 * s, 40 * s, 36 * s, SKY, r=3) + rect(x + 140 * s, y - 120 * s, 40 * s, 36 * s, SKY, r=3))


def window(x, y, w, h, frame=WHITE, glass=SKY):
    return rect(x, y, w, h, frame, r=4) + rect(x + 6, y + 6, w - 12, h - 12, glass, r=2) + rect(x + w / 2 - 3, y + 6, 6, h - 12, frame) + rect(x + 6, y + h / 2 - 3, w - 12, 6, frame)


def rain(seed=1, n=70, color="#7C8BA6", area=(0, 0, W, H)):
    rnd = random.Random(seed)
    x0, y0, x1, y1 = area
    out = []
    for _ in range(n):
        x, y = rnd.uniform(x0, x1), rnd.uniform(y0, y1)
        out.append(line([(x, y), (x - 6, y + 22)], color, 2.4, 'opacity="0.7"'))
    return "".join(out)


def snowflakes(seed=2, n=60, area=(0, 0, W, 360)):
    rnd = random.Random(seed)
    x0, y0, x1, y1 = area
    return "".join(circle(rnd.uniform(x0, x1), rnd.uniform(y0, y1), rnd.uniform(2.5, 5), WHITE, 'opacity="0.9"') for _ in range(n))


def cloud(x, y, s=1.0, color=WHITE):
    return circle(x, y, 30 * s, color) + circle(x + 35 * s, y - 12 * s, 36 * s, color) + circle(x + 72 * s, y, 28 * s, color) + rect(x, y, 72 * s, 28 * s, color)


def table(x, y, w, h=70, top=WOOD, legs=WOOD_DARK, thick=14):
    return rect(x + 12, y, 12, h, legs) + rect(x + w - 24, y, 12, h, legs) + rect(x, y - thick, w, thick, top, r=4)


def chair(x, y, s=1.0, color=WOOD_DARK, facing=1):
    back_x = x - 26 * s if facing > 0 else x + 18 * s
    return (rect(back_x, y - 70 * s, 8 * s, 70 * s, color, r=3) + rect(x - 26 * s, y - 6 * s, 52 * s, 10 * s, color, r=3)
            + rect(x - 24 * s, y, 7 * s, 40 * s, color) + rect(x + 17 * s, y, 7 * s, 40 * s, color))


def plate(x, y, food=None, s=1.0):
    out = ellipse(x, y, 30 * s, 9 * s, WHITE) + ellipse(x, y, 20 * s, 5.5 * s, LIGHT)
    if food:
        out += ellipse(x, y - 3 * s, 13 * s, 5 * s, food)
    return out


def book(x, y, s=1.0, color=RED, open_=True):
    if open_:
        return poly([(x - 22 * s, y - 4 * s), (x, y), (x, y - 26 * s), (x - 22 * s, y - 30 * s)], WHITE) + poly([(x + 22 * s, y - 4 * s), (x, y), (x, y - 26 * s), (x + 22 * s, y - 30 * s)], LIGHT) + line([(x - 23 * s, y - 2 * s), (x, y + 2 * s), (x + 23 * s, y - 2 * s)], color, 4 * s)
    return rect(x - 14 * s, y - 20 * s, 28 * s, 20 * s, color, r=2)


def phone(x, y, s=1.0):
    return rect(x - 5 * s, y - 11 * s, 10 * s, 22 * s, INK, r=2 * s)


def laptop(x, y, s=1.0):
    """Portable ouvert vu de dos (écran gris) posé sur une table en y."""
    return rect(x - 48 * s, y - 6 * s, 96 * s, 6 * s, GRAY, r=2) + rect(x - 42 * s, y - 66 * s, 84 * s, 60 * s, "#5A5F6A", r=4) + circle(x, y - 36 * s, 5 * s, "#7C818C")


def monitor(x, y, s=1.0, screen=SKY):
    return rect(x - 8 * s, y - 30 * s, 16 * s, 30 * s, GRAY) + rect(x - 30 * s, y - 4 * s, 60 * s, 6 * s, GRAY, r=2) + rect(x - 55 * s, y - 95 * s, 110 * s, 70 * s, INK, r=6) + rect(x - 49 * s, y - 89 * s, 98 * s, 58 * s, screen, r=3)


def suitcase(x, y, s=1.0, color=VIOLET):
    return (line([(x - 8 * s, y - 70 * s), (x - 8 * s, y - 95 * s), (x + 8 * s, y - 95 * s), (x + 8 * s, y - 70 * s)], GRAY, 4 * s)
            + rect(x - 24 * s, y - 72 * s, 48 * s, 66 * s, color, r=7 * s) + rect(x - 12 * s, y - 64 * s, 4 * s, 50 * s, shade(color, 0.8)) + rect(x + 8 * s, y - 64 * s, 4 * s, 50 * s, shade(color, 0.8))
            + circle(x - 15 * s, y - 3 * s, 5 * s, INK) + circle(x + 15 * s, y - 3 * s, 5 * s, INK))


def umbrella(x, y, s=1.0, color=RED, open_=True, tilt=0):
    """(x, y) = poignée. Le dôme est au-dessus."""
    if not open_:
        return line([(x, y), (x, y - 90 * s)], INK, 3 * s) + poly([(x - 9 * s, y - 25 * s), (x + 9 * s, y - 25 * s), (x, y - 95 * s)], color)
    top = y - 110 * s
    d = f"M{x - 85 * s},{top + 30 * s} Q{x},{top - 55 * s} {x + 85 * s},{top + 30 * s} Q{x + 64 * s},{top + 18 * s} {x + 42 * s},{top + 30 * s} Q{x + 21 * s},{top + 18 * s} {x},{top + 30 * s} Q{x - 21 * s},{top + 18 * s} {x - 42 * s},{top + 30 * s} Q{x - 64 * s},{top + 18 * s} {x - 85 * s},{top + 30 * s} Z"
    return group([path(f"M{x},{y} v{-110 * s + 30 * s}", stroke=INK, width=3 * s), path(f"M{x},{y} q0,{8 * s} {-8 * s},{8 * s}", stroke=INK, width=3 * s), path(d, fill=color)], f"rotate({tilt} {x} {y})")


def fruit_pile(x, y, kinds, s=1.0, seed=3):
    rnd = random.Random(seed)
    out = []
    for i in range(len(kinds) * 4):
        k = kinds[i % len(kinds)]
        fx, fy = x + rnd.uniform(-55, 55) * s, y - rnd.uniform(0, 22) * s
        if k == "banana":
            out.append(path(f"M{fx - 16 * s},{fy} q{16 * s},{14 * s} {32 * s},0", stroke=SUN, width=7 * s))
        elif k == "mango":
            out.append(ellipse(fx, fy, 12 * s, 9 * s, ORANGE))
        elif k == "pineapple":
            out.append(ellipse(fx, fy - 6 * s, 10 * s, 15 * s, "#D9A13B") + poly([(fx - 8 * s, fy - 20 * s), (fx + 8 * s, fy - 20 * s), (fx, fy - 36 * s)], GREEN))
        elif k == "tomato":
            out.append(circle(fx, fy, 9 * s, RED) + circle(fx, fy - 8 * s, 2.5 * s, GREEN))
        elif k == "apple":
            out.append(circle(fx, fy, 9 * s, "#C0392B"))
        elif k == "orange":
            out.append(circle(fx, fy, 9 * s, ORANGE))
        elif k == "lettuce":
            out.append(circle(fx, fy, 11 * s, GRASS_DARK))
    return "".join(out)


def basket(x, y, s=1.0, items=("apple", "banana", "lettuce")):
    return fruit_pile(x, y - 26 * s, items, 0.55 * s, seed=7) + path(f"M{x - 40 * s},{y - 30 * s} h{80 * s} l{-10 * s},{30 * s} h{-60 * s} z", fill=WOOD) + path(f"M{x - 30 * s},{y - 30 * s} q{30 * s},{-45 * s} {60 * s},0", stroke=WOOD_DARK, width=4 * s)


def shelves(x, y, w, h, rows=3, seed=4):
    rnd = random.Random(seed)
    colors = [RED, SUN, ACCENT, GREEN, ORANGE, VIOLET, TEAL, WHITE]
    out = [rect(x, y, w, h, "#E6E0D6")]
    row_h = h / rows
    for r in range(rows):
        sy = y + (r + 1) * row_h
        out.append(rect(x, sy - 6, w, 6, WOOD_DARK))
        cx = x + 8
        while cx < x + w - 24:
            bw, bh = rnd.uniform(16, 30), rnd.uniform(24, row_h - 14)
            out.append(rect(cx, sy - 6 - bh, bw, bh, rnd.choice(colors), r=3))
            cx += bw + 5
    return "".join(out)


def board(x, y, w, h, color="#2F5D50", frame=WOOD, lines=3, white=False):
    surf = WHITE if white else color
    ink = "#3A4A8A" if white else "#E8F0EA"
    out = rect(x - 8, y - 8, w + 16, h + 16, frame if not white else GRAY, r=4) + rect(x, y, w, h, surf)
    for i in range(lines):
        lw = w * (0.75 - 0.12 * i)
        out += path(f"M{x + 24},{y + 40 + i * 36} q{lw / 4},-10 {lw / 2},0 t{lw / 2},0", stroke=ink, width=4)
    return out


def desk(x, y, w=90, color=WOOD):
    return rect(x, y, w, 12, color, r=3) + rect(x + 8, y + 12, 8, 50, WOOD_DARK) + rect(x + w - 16, y + 12, 8, 50, WOOD_DARK)


def balloon(x, y, color, s=1.0):
    return path(f"M{x},{y + 34 * s} q{6 * s},{30 * s} {-4 * s},{60 * s}", stroke=GRAY, width=1.5) + ellipse(x, y, 22 * s, 28 * s, color) + poly([(x - 4 * s, y + 30 * s), (x + 4 * s, y + 30 * s), (x, y + 25 * s)], color)


def garland(x0, x1, y, seed=5):
    rnd = random.Random(seed)
    colors = [RED, SUN, ACCENT, GREEN, VIOLET, ORANGE]
    out = [path(f"M{x0},{y} Q{(x0 + x1) / 2},{y + 50} {x1},{y}", stroke=GRAY, width=2)]
    n = 12
    for i in range(1, n):
        t = i / n
        px = x0 + (x1 - x0) * t
        py = y + 100 * t * (1 - t)
        out.append(poly([(px - 10, py), (px + 10, py), (px, py + 22)], colors[i % len(colors)]))
    _ = rnd
    return "".join(out)


def car(x, y, s=1.0, color=ACCENT):
    return (path(f"M{x},{y - 20 * s} h{240 * s} v{-40 * s} q0,{-12 * s} {-14 * s},{-14 * s} h{-30 * s} l{-40 * s},{-40 * s} h{-100 * s} l{-40 * s},{40 * s} h{-6 * s} q{-10 * s},0 {-10 * s},{14 * s} z", fill=color)
            + poly([(x + 66 * s, y - 76 * s), (x + 110 * s, y - 76 * s), (x + 110 * s, y - 112 * s), (x + 98 * s, y - 112 * s)], SKY)
            + poly([(x + 118 * s, y - 76 * s), (x + 170 * s, y - 76 * s), (x + 140 * s, y - 112 * s), (x + 118 * s, y - 112 * s)], SKY)
            + circle(x + 52 * s, y - 18 * s, 22 * s, INK) + circle(x + 52 * s, y - 18 * s, 9 * s, GRAY)
            + circle(x + 190 * s, y - 18 * s, 22 * s, INK) + circle(x + 190 * s, y - 18 * s, 9 * s, GRAY))


def bus(x, y, s=1.0, color=SUN, windows=5):
    out = rect(x, y - 150 * s, 420 * s, 130 * s, color, r=14 * s)
    for i in range(windows):
        out += rect(x + (80 + i * 64) * s, y - 135 * s, 50 * s, 44 * s, SKY, r=4)
    out += rect(x + 14 * s, y - 135 * s, 48 * s, 110 * s, shade(color, 0.85), r=4) + rect(x + 20 * s, y - 128 * s, 36 * s, 50 * s, SKY, r=3)
    out += rect(x, y - 60 * s, 420 * s, 8 * s, INK)
    out += circle(x + 100 * s, y - 20 * s, 24 * s, INK) + circle(x + 330 * s, y - 20 * s, 24 * s, INK)
    out += circle(x + 100 * s, y - 20 * s, 10 * s, GRAY) + circle(x + 330 * s, y - 20 * s, 10 * s, GRAY)
    return out


def sun_disc(x, y, r=40):
    return circle(x, y, r, SUN)


def dog(x, y, s=1.0, color=BROWN, face=1):
    f = face
    return group([
        line([(x - 30 * s * f, y - 40 * s), (x - 48 * s * f, y - 60 * s)], color, 7 * s),
        ellipse(x, y - 42 * s, 38 * s, 18 * s, color),
        line([(x - 26 * s, y - 34 * s), (x - 28 * s, y)], color, 9 * s), line([(x - 12 * s, y - 34 * s), (x - 10 * s, y)], shade(color, 0.85), 9 * s),
        line([(x + 14 * s, y - 34 * s), (x + 12 * s, y)], shade(color, 0.85), 9 * s), line([(x + 28 * s, y - 34 * s), (x + 30 * s, y)], color, 9 * s),
        circle(x + 40 * s * f, y - 62 * s, 16 * s, color), ellipse(x + 54 * s * f, y - 58 * s, 10 * s, 7 * s, shade(color, 1.2)),
        ellipse(x + 34 * s * f, y - 62 * s, 6 * s, 13 * s, shade(color, 0.7)), circle(x + 44 * s * f, y - 66 * s, 2.2 * s, INK),
        circle(x + 62 * s * f, y - 60 * s, 3 * s, INK),
    ])


def cat_sleeping(x, y, s=1.0, color="#D9822B"):
    return (ellipse(x, y - 24 * s, 62 * s, 28 * s, color) + circle(x + 48 * s, y - 20 * s, 22 * s, color)
            + poly([(x + 36 * s, y - 36 * s), (x + 42 * s, y - 52 * s), (x + 50 * s, y - 38 * s)], color) + poly([(x + 52 * s, y - 38 * s), (x + 62 * s, y - 50 * s), (x + 64 * s, y - 32 * s)], color)
            + path(f"M{x + 40 * s},{y - 20 * s} q{4 * s},{3 * s} {8 * s},0", stroke=INK, width=2) + path(f"M{x + 52 * s},{y - 20 * s} q{4 * s},{3 * s} {8 * s},0", stroke=INK, width=2)
            + path(f"M{x - 60 * s},{y - 14 * s} q{30 * s},{20 * s} {90 * s},{6 * s}", stroke=shade(color, 0.8), width=12 * s)
            + path(f"M{x - 30 * s},{y - 44 * s} q{10 * s},{-6 * s} {20 * s},0 M{x - 6 * s},{y - 48 * s} q{10 * s},{-6 * s} {20 * s},0", stroke=shade(color, 0.75), width=4 * s))


def bicycle(x, y, s=1.0, color=TEAL, upside_down=False):
    r = 42 * s
    if upside_down:
        return group([bicycle(x, y, s, color)], f"rotate(180 {x + 60 * s} {y - 40 * s})")
    out = circle(x, y - r, r, "none", f'stroke="{INK}" stroke-width="{7 * s}"') + circle(x + 120 * s, y - r, r, "none", f'stroke="{INK}" stroke-width="{7 * s}"')
    out += line([(x, y - r), (x + 45 * s, y - r - 50 * s), (x + 100 * s, y - r - 50 * s), (x + 120 * s, y - r)], color, 7 * s)
    out += line([(x, y - r), (x + 55 * s, y - r), (x + 45 * s, y - r - 50 * s)], color, 7 * s)
    out += line([(x + 55 * s, y - r), (x + 100 * s, y - r - 50 * s)], color, 7 * s)
    out += line([(x + 40 * s, y - r - 60 * s), (x + 58 * s, y - r - 60 * s)], INK, 7 * s)
    out += line([(x + 100 * s, y - r - 50 * s), (x + 104 * s, y - r - 66 * s), (x + 92 * s, y - r - 72 * s)], INK, 6 * s)
    return out
