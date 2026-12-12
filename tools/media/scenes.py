"""Scènes des questions à image de la CO : une fonction par question (clé sNN-qNN)."""

from __future__ import annotations

from scene import *  # noqa: F401,F403

SCENES = {}


def scene(*keys):
    def deco(fn):
        for k in keys:
            SCENES[k] = fn
        return fn
    return deco


# Postures courantes.
STAND = {"arms": {"l": (-10, -4), "r": (10, 4)}, "legs": {"l": (-4, 0), "r": (4, 0)}}
WALK_R = {"arms": {"l": (-25, -10), "r": (25, 35)}, "legs": {"l": (-22, -8), "r": (22, 8)}}
WALK_L = {"arms": {"l": (25, 10), "r": (-25, -35)}, "legs": {"l": (22, 8), "r": (-22, -8)}}
SIT_R = {"legs": {"l": (85, 5), "r": (92, 0)}}
SIT_L = {"legs": {"l": (-92, 0), "r": (-85, -5)}}


def person(x, y, s=1.0, **kw):
    pose = kw.pop("pose", {})
    merged = {**pose, **kw}
    p = Person(x, y, s, **merged)
    return p, p.draw()


def card(x, y, s=1.0):
    return rect(x - 12 * s, y - 8 * s, 24 * s, 16 * s, ACCENT, r=3) + rect(x - 12 * s, y - 4 * s, 24 * s, 4 * s, INK)


@scene("s01-q01", "s10-q03")
def grocery_checkout():
    out = [bg_indoor(WALL, FLOOR, 380), shelves(20, 90, 330, 270, seed=11), shelves(470, 90, 310, 270, seed=12)]
    cashier, d = person(580, 335, 1.35, skin=SKIN[3], style="bun", top=RED, face=-1, arms={"l": (-60, -100), "r": (-20, -60)})
    out.append(d)
    out.append(rect(380, 370, 400, 190, "#5F6B7A") + rect(370, 356, 420, 18, "#3E4652", r=4))
    out.append(basket(480, 356, 1.4, ("apple", "banana", "lettuce", "tomato")))
    out.append(rect(690, 300, 60, 56, INK, r=6) + rect(696, 306, 48, 26, "#8FD3A8", r=3))
    man, d = person(250, 410, 1.45, skin=SKIN[1], style="short", top=TEAL, bottom=NAVY, face=1,
                    arms={"l": (-15, -5), "r": (70, 95)}, legs={"l": (-6, 0), "r": (6, 0)})
    out.append(d)
    hx, hy = man.at["hand_r"]
    out.append(card(hx + 14, hy - 4, 1.3))
    return svg(out)


@scene("s01-q02")
def umbrella_rain():
    out = [rect(0, 0, W, 360, SKY_GRAY), rect(0, 360, W, 200, STREET)]
    out.append(rect(0, 120, 220, 240, "#B8AFA3") + rect(600, 80, 200, 280, "#A9B4C2"))
    for x in (30, 90, 150):
        out.append(window(x, 160, 44, 60, glass="#E1E8F2"))
    for x in (630, 700):
        out.append(window(x, 130, 50, 70, glass="#E1E8F2"))
    out.append(ellipse(200, 500, 90, 12, "#9AA6B5") + ellipse(620, 470, 70, 10, "#9AA6B5"))
    woman, d = person(420, 400, 1.45, skin=SKIN[2], style="long", top=SUN, bottom=NAVY, skirt=False, face=1,
                      pose=WALK_R, arms={"l": (-20, -8), "r": (30, 150)})
    out.append(d)
    hx, hy = woman.at["hand_r"]
    out.append(umbrella(hx, hy + 6, 1.25, RED))
    out.append(rain(seed=21, n=90))
    return svg(out)


def classroom(teacher_style="long", seed=0, white=False):
    out = [bg_indoor(WALL_BLUE, FLOOR, 400), board(300, 60, 400, 200, white=white)]
    out.append(window(40, 80, 140, 160))
    teacher, d = person(250, 410, 1.35, skin=SKIN[(seed + 2) % 6], style=teacher_style, top=VIOLET, bottom=NAVY,
                        skirt=True, face=1, arms={"l": (-10, -5), "r": (140, 175)})
    out.append(d)
    hx, hy = teacher.at["hand_r"]
    out.append(line([(hx, hy), (hx + 8, hy - 14)], WHITE if not white else ACCENT, 5))
    # Élèves vus de dos, assis : seuls le dos et la tête dépassent du dossier.
    rows = [(470, [(150, 0), (330, 1), (510, 2), (690, 3)]), (540, [(70, 4), (250, 5), (430, 6), (610, 7)])]
    hairs = [HAIR_BLACK, HAIR_BROWN, HAIR_BLACK, HAIR_BLOND, HAIR_BLACK, HAIR_BROWN, HAIR_BLACK, HAIR_BLACK]
    tops = [ACCENT, RED, GREEN, SUN, ORANGE, TEAL, VIOLET, RED]
    for y, kids in rows:
        for x, i in kids:
            out.append(rect(x - 60, y - 70, 120, 10, WOOD, r=3))
            _, d = person(x, y, 1.9, child=True, back=True, skin=SKIN[(i + seed) % 6], hair=hairs[i],
                          style="short" if i % 2 else "braids", top=tops[i], arms={"l": (-20, -5), "r": (20, 5)})
            out.append(d)
            out.append(rect(x - 36, y - 26, 72, 120, WOOD_DARK, r=6))
    return out


@scene("s01-q03", "s12-q03")
def classroom_teacher():
    return svg(classroom())


@scene("s06-q02", "s14-q04")
def classroom_whiteboard():
    return svg(classroom(teacher_style="bun", seed=3, white=True))


def family_meal(seed=0):
    out = [bg_indoor(WALL, FLOOR, 380), window(560, 70, 160, 150)]
    out.append(rect(60, 150, 180, 120, "#E2D5C0", r=6) + rect(70, 160, 160, 100, WHITE, r=4))
    people = [
        (170, dict(skin=SKIN[1], style="short", top=ACCENT, face=1, s=1.6)),
        (300, dict(skin=SKIN[2], style="curly", top=RED, face=1, child=True, s=2.1)),
        (500, dict(skin=SKIN[0], style="long", top=SUN, face=-1, s=1.6)),
        (630, dict(skin=SKIN[1], style="braids", top=GREEN, face=-1, child=True, s=2.1)),
    ]
    for x, kw in people:
        s = kw.pop("s")
        facing = kw["face"]
        out.append(chair(x, 440, 1.4, facing=facing))
        _, d = person(x, 436, s, legs=SIT_R["legs"] if facing > 0 else SIT_L["legs"],
                      arms={"l": (-20, 40), "r": (20, 70)} if facing > 0 else {"l": (-20, -70), "r": (20, -40)}, **kw)
        out.append(d)
    out.append(table(190, 430, 420, 130))
    for x, food in ((260, GREEN), (340, ORANGE), (460, "#C0392B"), (540, SUN)):
        out.append(plate(x, 414, food))
    out.append(ellipse(400, 404, 36, 14, WHITE) + ellipse(400, 398, 28, 10, "#D35400"))
    return out


@scene("s01-q04", "s10-q04")
def family_table():
    return svg(family_meal())


def office(out=None, wall=WALL_BLUE):
    out = out if out is not None else []
    out += [bg_indoor(wall, "#C9CED6", 400), window(520, 60, 200, 170)]
    out.append(rect(60, 90, 120, 160, "#D8DEE8", r=4) + rect(72, 104, 96, 20, ACCENT, r=3) + rect(72, 134, 70, 14, GRAY, r=3) + rect(72, 160, 84, 14, GRAY, r=3))
    return out


@scene("s02-q01", "s13-q01")
def office_phone():
    out = office()
    out.append(chair(330, 440, 1.5, color=INK))
    probe = Person(330, 436, 1.5, face=1)
    probe.draw()
    ex, ey = probe.at["head"]
    woman, d = person(330, 436, 1.5, skin=SKIN[2], style="bun", top=ACCENT, bottom=NAVY, face=1,
                      legs=SIT_R["legs"], arms={"l": (-10, -5), "r": ("to", ex + 4, ey + 14, 1)})
    out.append(d)
    out.append(group([rect(ex - 4, ey - 8, 12, 30, INK, r=3)], f"rotate(-25 {ex} {ey})"))
    out.append(table(380, 440, 340, 120, top="#E6E0D6", legs=GRAY))
    out.append(monitor(560, 426, 1.3))
    out.append(rect(470, 418, 90, 10, GRAY, r=3))
    return svg(out)


@scene("s07-q02")
def office_laptop():
    out = office(wall=WALL)
    out.append(chair(300, 440, 1.5, color=INK))
    _, d = person(300, 436, 1.5, skin=SKIN[4], style="long", hair=HAIR_BROWN, top=VIOLET, bottom=NAVY, face=1,
                  legs=SIT_R["legs"], arms={"l": (40, 85), "r": (55, 95)})
    out.append(d)
    out.append(table(340, 440, 380, 120, top="#E6E0D6", legs=GRAY))
    out.append(laptop(470, 426, 1.3))
    out.append(rect(600, 380, 40, 46, WHITE, r=4) + rect(640, 392, 12, 20, WHITE, r=6))
    return svg(out)


def park(out=None, trees=((120, 1.2), (690, 1.3))):
    out = out if out is not None else []
    out.append(bg_outdoor(GRASS, SKY, 340))
    out.append(cloud(80, 80) + cloud(520, 60, 0.8))
    for x, s in trees:
        out.append(tree(x, 360, s))
    out.append(path("M0,470 Q400,420 800,480 L800,520 Q400,470 0,520 Z", fill="#E3D6BE"))
    return out


def bench(x, y, s=1.0):
    return (rect(x, y - 40 * s, 200 * s, 12 * s, WOOD, r=3) + rect(x, y - 80 * s, 200 * s, 10 * s, WOOD, r=3) + rect(x, y - 62 * s, 200 * s, 10 * s, WOOD, r=3)
            + rect(x + 14 * s, y - 40 * s, 10 * s, 40 * s, INK) + rect(x + 176 * s, y - 40 * s, 10 * s, 40 * s, INK))


@scene("s02-q02")
def boy_reading_bench():
    out = park(trees=((110, 1.3), (420, 1.1), (700, 1.3)))
    out.append(bench(260, 470, 1.4))
    boy, d = person(370, 418, 1.9, child=True, skin=SKIN[1], style="short", top=ORANGE, bottom=NAVY, face=1,
                    legs={"l": (80, 0), "r": (88, 0)}, arms={"l": (30, 120), "r": (50, 140)})
    out.append(d)
    hx, hy = boy.at["hand_r"]
    out.append(book(hx - 6, hy + 4, 1.3, ACCENT))
    return svg(out)


@scene("s02-q03")
def handshake():
    out = office(wall=WALL)
    man, d = person(300, 410, 1.5, skin=SKIN[1], style="short", top=NAVY, bottom=NAVY, face=1, coat=True,
                    arms={"l": (-10, -5), "r": (60, 95)})
    out.append(d)
    woman, d = person(500, 410, 1.5, skin=SKIN[4], hair=HAIR_BROWN, style="bun", top=GRAY, bottom=INK, skirt=True, face=-1,
                      arms={"l": (-60, -95), "r": (10, 5)})
    out.append(d)
    mx = (man.at["hand_r"][0] + woman.at["hand_l"][0]) / 2
    my = (man.at["hand_r"][1] + woman.at["hand_l"][1]) / 2
    out.append(ellipse(mx, my, 16, 10, SKIN[2]))
    return svg(out)


def market_stall(out, kinds, x=200, w=420):
    out.append(rect(x, 170, w, 20, RED) + path(f"M{x},{190} " + " ".join(f"q{w / 16},{30} {w / 8},0" for _ in range(8)), fill=RED))
    out.append(rect(x + 10, 190, 10, 230, WOOD_DARK) + rect(x + w - 20, 190, 10, 230, WOOD_DARK))
    out.append(rect(x - 10, 380, w + 20, 120, WOOD, r=6) + rect(x - 10, 370, w + 20, 16, WOOD_DARK, r=4))
    for i, k in enumerate(kinds):
        cx = x + 70 + i * (w - 140) / max(1, len(kinds) - 1)
        out.append(fruit_pile(cx, 372, (k,), 1.2, seed=i + 30))
    return out


@scene("s02-q04")
def fruit_market():
    out = [bg_outdoor(SIDEWALK, SKY, 330), cloud(600, 70)]
    vendor, d = person(400, 340, 1.4, skin=SKIN[0], style="short", top=GREEN, face=1, arms={"l": (-20, -10), "r": (60, 110)})
    out.append(d)
    market_stall(out, ("mango", "banana", "pineapple"))
    client, d = person(700, 430, 1.5, skin=SKIN[2], style="braids", top=SUN, bottom=VIOLET, skirt=True, face=-1,
                       arms={"l": (-60, -100), "r": (15, 5)})
    out.append(d)
    hx, hy = client.at["hand_l"]
    out.append(ellipse(hx - 10, hy, 12, 9, ORANGE))
    return svg(out)


@scene("s14-q01")
def tomato_market():
    out = [bg_outdoor(SIDEWALK, SKY, 330), cloud(120, 70)]
    vendor, d = person(400, 340, 1.4, skin=SKIN[3], style="short", hair=HAIR_GRAY, top=TEAL, face=-1)
    out.append(d)
    market_stall(out, ("tomato", "lettuce", "tomato"))
    client, d = person(140, 430, 1.5, skin=SKIN[1], style="long", top=VIOLET, bottom=NAVY, skirt=True, face=1,
                       arms={"l": (-10, -5), "r": (60, 100)})
    out.append(d)
    hx, hy = client.at["hand_r"]
    out.append(circle(hx + 8, hy, 10, RED))
    out.append(basket(client.at["hand_l"][0], client.at["hand_l"][1] + 30, 0.9, ("tomato", "lettuce")))
    return svg(out)


def snow_yard(out=None, house_x=430):
    out = out if out is not None else []
    out.append(bg_outdoor(SNOW, "#D8E4F2", 330))
    out.append(house(house_x, 340, 1.4, roof="#7A3B2E"))
    out.append(path(f"M{house_x - 20},{120} Q{house_x + 140},{90} {house_x + 300},{120}", stroke=WHITE, width=14))
    out.append(pine(110, 360, 1.2, snow=True))
    out.append(snowflakes(seed=8))
    return out


def shoveller(x, kw):
    p, d = person(x, 430, 1.5, coat=True, face=1, legs={"l": (-25, 0), "r": (15, 15)},
                  arms={"l": (40, 70), "r": (55, 95)}, **kw)
    lh = p.at["hand_l"]
    rh = p.at["hand_r"]
    shovel = line([(lh[0] - 10, lh[1] - 30), (rh[0] + 40, rh[1] + 60)], WOOD_DARK, 7) + poly(
        [(rh[0] + 30, rh[1] + 55), (rh[0] + 75, rh[1] + 50), (rh[0] + 80, rh[1] + 85), (rh[0] + 35, rh[1] + 90)], GRAY)
    return d + shovel + ellipse(rh[0] + 70, rh[1] + 90, 40, 12, WHITE, f'stroke="{SKY_GRAY}" stroke-width="2"')


@scene("s03-q01")
def man_shovels_snow():
    out = snow_yard()
    out.append(shoveller(330, dict(skin=SKIN[1], style="short", top=RED, bottom=NAVY, hat=("tuque", NAVY))))
    return svg(out)


@scene("s16-q01")
def woman_shovels_snow():
    out = snow_yard()
    out.append(shoveller(330, dict(skin=SKIN[2], style="long", top=VIOLET, bottom=INK, hat=("tuque", RED))))
    return svg(out)


def exam_room(out=None):
    out = out if out is not None else []
    out += [bg_indoor("#E6F0EE", "#CFD8DC", 400), rect(600, 70, 150, 190, WHITE, r=6)]
    out.append(rect(620, 90, 110, 10, GRAY, r=3) + rect(620, 112, 80, 10, GRAY, r=3) + circle(675, 190, 34, "#DDE7F5") + path("M655,190 h40 M675,170 v40", stroke=RED, width=8))
    return out


def stethoscope_on(x, y):
    return circle(x, y, 7, GRAY) + circle(x, y, 4, "#5A5F6A")


def doctor_exam(patient_kw, doctor_kw):
    out = exam_room()
    out.append(rect(110, 380, 250, 30, "#8FB8C9", r=8) + rect(130, 410, 14, 80, GRAY) + rect(326, 410, 14, 80, GRAY))
    patient, d = person(240, 378, 1.5, face=1, legs={"l": (40, 5), "r": (35, 0)}, arms={"l": (-10, 0), "r": (15, 10)}, **patient_kw)
    out.append(d)
    doctor, d = person(470, 430, 1.55, face=-1, top=WHITE, bottom=NAVY, coat=True, arms={"l": (-80, -110), "r": (10, 0)}, **doctor_kw)
    out.append(d)
    hx, hy = doctor.at["hand_l"]
    nx, ny = doctor.at["shoulder"]
    out.append(path(f"M{nx - 14},{ny + 4} Q{nx - 10},{ny + 60} {hx + 10},{hy + 6}", stroke="#4A5568", width=3))
    out.append(stethoscope_on(hx - 6, hy))
    return out


@scene("s03-q02")
def doctor_woman():
    return svg(doctor_exam(dict(skin=SKIN[2], style="long", top=SUN, bottom=NAVY), dict(skin=SKIN[4], style="short", hair=HAIR_BROWN)))


@scene("s20-q04")
def doctor_man():
    return svg(doctor_exam(dict(skin=SKIN[4], style="short", hair=HAIR_GRAY, top=TEAL, bottom=NAVY), dict(skin=SKIN[0], style="bun")))


def snowman(x, y, s=1.0):
    return (circle(x, y - 50 * s, 55 * s, WHITE, f'stroke="{SKY_GRAY}" stroke-width="3"') + circle(x, y - 140 * s, 40 * s, WHITE, f'stroke="{SKY_GRAY}" stroke-width="3"')
            + circle(x, y - 205 * s, 30 * s, WHITE, f'stroke="{SKY_GRAY}" stroke-width="3"') + poly([(x, y - 205 * s), (x + 30 * s, y - 200 * s), (x, y - 196 * s)], ORANGE)
            + circle(x - 10 * s, y - 214 * s, 3.5 * s, INK) + circle(x + 10 * s, y - 214 * s, 3.5 * s, INK)
            + rect(x - 28 * s, y - 238 * s, 56 * s, 8 * s, INK) + rect(x - 18 * s, y - 272 * s, 36 * s, 36 * s, INK)
            + line([(x - 38 * s, y - 145 * s), (x - 85 * s, y - 175 * s)], BROWN, 5 * s) + line([(x + 38 * s, y - 145 * s), (x + 85 * s, y - 180 * s)], BROWN, 5 * s)
            + circle(x, y - 150 * s, 4 * s, INK) + circle(x, y - 130 * s, 4 * s, INK))


def snow_kids(kids, extra=None):
    out = [bg_outdoor(SNOW, "#D8E4F2", 330), pine(90, 360, 1.1, snow=True), pine(720, 360, 1.2, snow=True), snowflakes(seed=4)]
    if extra:
        out.append(extra)
    for x, kw in kids:
        _, d = person(x, 440, 2.0, child=True, coat=True, **kw)
        out.append(d)
    return out


@scene("s03-q03")
def kids_snowman_three():
    kids = [(200, dict(skin=SKIN[1], top=RED, bottom=NAVY, face=1, hat=("tuque", SUN), arms={"l": (-20, -10), "r": (70, 100)})),
            (560, dict(skin=SKIN[4], top=ACCENT, bottom=INK, face=-1, hat=("tuque", GREEN), arms={"l": (-70, -100), "r": (20, 10)})),
            (640, dict(skin=SKIN[2], top=SUN, bottom=NAVY, face=-1, hat=("tuque", RED), style="braids", arms={"l": (-30, -160), "r": (20, 5)}))]
    return svg(snow_kids(kids, snowman(390, 470, 1.15)))


@scene("s10-q02")
def kids_snowman_two():
    kids = [(240, dict(skin=SKIN[0], top=ORANGE, bottom=NAVY, face=1, hat=("tuque", ACCENT), arms={"l": (-20, -10), "r": (70, 100)})),
            (580, dict(skin=SKIN[3], top=VIOLET, bottom=INK, face=-1, hat=("tuque", RED), style="long", arms={"l": (-70, -100), "r": (20, 10)}))]
    return svg(snow_kids(kids, snowman(410, 470, 1.15)))


@scene("s19-q03")
def snowball_fight():
    out = snow_kids([
        (200, dict(skin=SKIN[1], top=RED, bottom=NAVY, face=1, hat=("tuque", SUN), arms={"l": (-20, -10), "r": (150, 120)}, legs={"l": (-20, 0), "r": (20, 10)})),
        (380, dict(skin=SKIN[4], top=GREEN, bottom=INK, face=1, hat=("tuque", ACCENT), arms={"l": (40, 60), "r": (60, 80)})),
        (620, dict(skin=SKIN[2], top=ACCENT, bottom=NAVY, face=-1, hat=("tuque", RED), style="braids", arms={"l": (-150, -120), "r": (20, 10)}, legs={"l": (-20, -10), "r": (20, 0)})),
    ])
    out.append(circle(300, 250, 12, WHITE, f'stroke="{SKY_GRAY}" stroke-width="2"') + circle(520, 230, 12, WHITE, f'stroke="{SKY_GRAY}" stroke-width="2"'))
    out.append(path("M270,262 q-20,6 -40,4", stroke=SKY_GRAY, width=2) + path("M540,242 q20,6 40,4", stroke=SKY_GRAY, width=2))
    return svg(out)


@scene("s03-q04")
def train_boarding():
    out = [rect(0, 0, W, 330, "#D9DEE6"), rect(0, 330, W, 230, "#B4BAC4"), rect(0, 330, W, 14, SUN)]
    out.append(rect(60, 70, 740, 260, ACCENT, r=18) + rect(60, 250, 740, 16, WHITE))
    for x in (110, 250, 620, 720):
        out.append(rect(x, 110, 90, 80, SKY, r=8))
    out.append(rect(400, 100, 120, 230, shade(ACCENT, 0.8), r=6) + rect(412, 112, 96, 218, "#3B4A6B", r=4))
    woman, d = person(470, 410, 1.45, skin=SKIN[2], style="bun", top=RED, bottom=NAVY, face=1, lean=8,
                      legs={"l": (-10, 0), "r": (35, 20)}, arms={"l": (-30, -10), "r": (30, 140)})
    out.append(d)
    hx, hy = woman.at["hand_l"]
    out.append(suitcase(hx - 10, 478, 1.1, VIOLET))
    return svg(out)


def kitchen(out=None):
    out = out if out is not None else []
    out.append(bg_indoor("#F2EDE4", "#C9B79C", 380))
    out.append(rect(0, 120, W, 10, WOOD_DARK))
    for x in (60, 180, 560, 680):
        out.append(rect(x, 40, 110, 80, "#E5DCCB", r=4) + circle(x + 55, 100, 4, WOOD_DARK))
    out.append(rect(0, 330, W, 230, "#E5DCCB") + rect(0, 320, W, 18, "#9C9489"))
    return out


@scene("s04-q01")
def man_cooking():
    out = kitchen()
    man, d = person(340, 318, 1.75, skin=SKIN[1], style="short", top=ACCENT, apron=WHITE, face=1, arms={"l": ("to", 380, 300, 1), "r": ("to", 430, 298, 1)})
    out.append(d)
    out.append(rect(0, 330, W, 230, "#E5DCCB") + rect(0, 320, W, 18, "#9C9489"))
    out.append(rect(330, 306, 150, 14, WOOD, r=3))
    for i, c in enumerate((ORANGE, ORANGE, GREEN, GREEN, RED)):
        out.append(circle(360 + i * 20, 300, 7, c))
    hx, hy = man.at["hand_r"]
    out.append(line([(hx, hy), (hx + 30, hy + 12)], GRAY, 5))
    out.append(rect(560, 300, 160, 20, INK, r=4) + rect(590, 250, 100, 52, "#5A5F6A", r=8) + rect(570, 262, 22, 8, INK))
    for i in range(3):
        out.append(path(f"M{615 + i * 25},240 q-10,-20 0,-40 t0,-40", stroke="#C7CCD4", width=5, extra='opacity="0.8"'))
    return svg(out)


@scene("s04-q02")
def girl_bike():
    out = park(trees=((80, 1.0), (300, 1.1), (560, 1.0), (760, 1.1)))
    out.append(rect(0, 470, W, 50, "#8E96A3"))
    out.append(bicycle(290, 505, 1.5, TEAL))
    _, d = person(375, 360, 1.6, skin=SKIN[1], style="braids", top=SUN, bottom=NAVY, face=1, hat=("helmet", RED), lean=20,
                  legs={"l": (20, 10), "r": (-15, 40)}, arms={"l": (60, 80), "r": (70, 90)})
    out.append(d)
    return svg(out)


def departures_board(x, y, w=420, h=150):
    out = rect(x, y, w, h, INK, r=8)
    for i in range(4):
        yy = y + 22 + i * 32
        out += rect(x + 20, yy, 90, 14, SUN, r=2) + rect(x + 130, yy, 180, 14, WHITE, r=2) + rect(x + 330, yy, 70, 14, "#8FD3A8" if i % 2 else SUN, r=2)
    return out


@scene("s04-q03")
def airport_family():
    out = [bg_indoor("#E8EDF3", "#CBD2DB", 400), window(0, 40, 800, 120, frame="#B7C0CC", glass="#CFE0F5")]
    out.append(rect(360, 150, 12, 70, GRAY) + departures_board(180, 170))
    fam = [(170, dict(skin=SKIN[1], style="short", top=ACCENT, s=1.5)), (300, dict(skin=SKIN[2], style="long", top=RED, s=1.5, skirt=True)),
           (420, dict(skin=SKIN[1], style="curly", top=SUN, s=2.0, child=True)), (530, dict(skin=SKIN[2], style="braids", top=GREEN, s=2.0, child=True))]
    for x, kw in fam:
        s = kw.pop("s")
        _, d = person(x, 440, s, back=True, arms={"l": (-10, -5), "r": (12, 5)}, **kw)
        out.append(d)
    out.append(suitcase(240, 535, 1.2, VIOLET) + suitcase(620, 535, 1.3, TEAL) + suitcase(680, 535, 1.0, ORANGE))
    return svg(out)


@scene("s04-q04")
def shoe_store():
    out = [bg_indoor("#EFE6EA", "#D4C3B5", 390)]
    for r in range(3):
        y = 110 + r * 90
        out.append(rect(420, y, 360, 8, WOOD_DARK))
        for i in range(5):
            out.append(path(f"M{440 + i * 68},{y} v-26 h18 v14 q22,0 26,12 z", fill=[RED, INK, BROWN, ACCENT, SUN][(i + r) % 5]))
    out.append(rect(100, 380, 220, 40, ACCENT, r=8) + rect(110, 420, 12, 50, INK) + rect(300, 420, 12, 50, INK))
    woman, d = person(200, 380, 1.5, skin=SKIN[1], style="long", top=SUN, bottom=NAVY, face=1,
                      legs={"l": (80, 5), "r": (60, 40)}, arms={"l": (40, 10), "r": (70, 110)})
    out.append(d)
    fx, fy = woman.at["foot_r"]
    out.append(path(f"M{fx - 12},{fy + 6} v-50 h24 v36 q30,0 34,16 z", fill=BROWN))
    seller, d = person(460, 470, 1.5, skin=SKIN[3], style="short", top=NAVY, face=-1, legs={"l": (-60, 10), "r": (-20, 0)},
                       arms={"l": (-60, -90), "r": (-40, -80)})
    out.append(d)
    hx, hy = seller.at["hand_l"]
    out.append(rect(hx - 50, hy - 18, 60, 34, ORANGE, r=3) + rect(hx - 52, hy - 22, 64, 8, shade(ORANGE, 0.8), r=2))
    return svg(out)


def balcony(out=None):
    out = out if out is not None else []
    out.append(rect(0, 0, W, H, SKY) + rect(0, 0, 360, H, "#E3C9A8") + window(60, 60, 220, 300, glass="#B9D3EE"))
    out.append(rect(0, 470, W, 90, "#BFB3A3"))
    out.append(rect(360, 380, 440, 10, INK) + "".join(rect(380 + i * 34, 390, 6, 80, INK) for i in range(13)))
    return out


@scene("s05-q01", "s10-q01")
def watering_flowers():
    out = balcony([cloud(560, 80)])
    for x, c in ((560, RED), (650, SUN), (735, VIOLET)):
        out.append(path(f"M{x - 28},{390} h56 l-8,50 h-40 z", fill=ORANGE))
        out.append(line([(x, 390), (x, 340)], GREEN, 5) + circle(x - 12, 340, 12, c) + circle(x + 10, 336, 12, c) + circle(x, 322, 12, c))
    woman, d = person(430, 400, 1.5, skin=SKIN[1], style="bun", top=TEAL, bottom=NAVY, skirt=True, face=1,
                      arms={"l": (-10, -5), "r": (75, 70)})
    out.append(d)
    hx, hy = woman.at["hand_r"]
    out.append(path(f"M{hx - 10},{hy - 6} h40 v36 h-40 z", fill=GREEN) + line([(hx + 28, hy + 4), (hx + 70, hy - 10)], GREEN, 7))
    for i in range(5):
        out.append(line([(hx + 72 + i * 3, hy - 6 + i * 4), (hx + 86 + i * 4, hy + 30 + i * 5)], WATER, 2.5))
    return svg(out)


def chess_table(x, y):
    out = table(x - 90, y, 180, 80, top="#9AA3AE", legs=GRAY)
    for i in range(4):
        for j in range(4):
            if (i + j) % 2 == 0:
                out += rect(x - 40 + i * 20, y - 30 + j * 4, 20, 4, INK)
    out += rect(x - 40, y - 30, 80, 16, "none", extra=f'stroke="{INK}" stroke-width="2"')
    for i, c in enumerate((WHITE, WHITE, INK, INK)):
        px = x - 30 + i * 20
        out += rect(px - 5, y - 52, 10, 20, c, r=3, extra=f'stroke="{INK}" stroke-width="1.5"') + circle(px, y - 54, 6, c, f'stroke="{INK}" stroke-width="1.5"')
    return out


@scene("s05-q02", "s17-q03")
def chess_park():
    out = park(trees=((90, 1.3), (720, 1.2)))
    for x, f, kw in ((270, 1, dict(skin=SKIN[1], hair=HAIR_GRAY, style="bald", top=BROWN)), (530, -1, dict(skin=SKIN[4], hair=HAIR_GRAY, style="short", top=NAVY))):
        out.append(chair(x, 470, 1.4, color=GRAY, facing=f))
        _, d = person(x, 466, 1.5, face=f, legs=SIT_R["legs"] if f > 0 else SIT_L["legs"],
                      arms={"l": (-10, 30), "r": (40, 100)} if f > 0 else {"l": (-40, -100), "r": (10, -30)}, bottom=GRAY, **kw)
        out.append(d)
    out.append(chess_table(400, 440))
    return svg(out)


def crib(out, x, y):
    out.append(rect(x, y - 170, 12, 190, WOOD) + rect(x + 320, y - 170, 12, 190, WOOD))
    out.append(rect(x, y - 20, 332, 16, WOOD) + rect(x + 6, y - 60, 320, 40, WHITE, r=6))
    return out


def baby(out, x, y, blanket):
    out.append(ellipse(x + 40, y - 66, 34, 20, "#F3E9DA"))
    _, d = person(x + 150, y - 66, 1.8, child=True, skin=SKIN[2], style="curly", lean=90, face=0, eyes="closed",
                  legs={"l": (90, 90), "r": (90, 90)}, arms={"l": (60, 60), "r": (60, 60)})
    out.append(d)
    out.append(path(f"M{x + 95},{y - 40} q0,-46 40,-46 h150 q20,0 20,30 v16 z", fill=blanket))
    return out


@scene("s05-q03", "s15-q03")
def baby_sleeping():
    out = [bg_indoor("#F2E8F0", "#D8C8B8", 380), window(560, 60, 160, 150, glass="#C9D8EE")]
    out.append(circle(130, 110, 40, SUN, 'opacity="0.35"'))
    out.append(path("M140,90 a26,26 0 1 0 22,40 a20,20 0 1 1 -22,-40 z", fill=SUN))
    crib(out, 230, 470)
    baby(out, 270, 470, SUN)
    for i in range(9):
        out.append(rect(240 + i * 36, 300, 8, 150, WOOD))
    return svg(out)


@scene("s05-q04")
def bank_counter():
    out = [bg_indoor("#E5E9EF", "#C8CDD5", 390)]
    clerk, d = person(560, 330, 1.4, skin=SKIN[1], style="long", top=NAVY, face=-1, arms={"l": (-40, -80), "r": (10, 20)})
    out.append(d)
    out.append(monitor(670, 330, 1.0))
    out.append(rect(380, 330, 420, 230, "#7C8796") + rect(370, 316, 440, 18, "#5A6472", r=4))
    out.append(rect(400, 110, 380, 206, "#CFE3F2", 4, 'opacity="0.55"') + rect(400, 110, 380, 8, GRAY) + rect(586, 110, 8, 206, GRAY))
    client, d = person(270, 420, 1.5, skin=SKIN[3], style="short", top=GREEN, face=1, arms={"l": (-10, -5), "r": (60, 110)})
    out.append(d)
    hx, hy = client.at["hand_r"]
    out.append(rect(hx, hy - 8, 30, 20, WHITE, r=2))
    return svg(out)


def garage(out=None):
    out = out if out is not None else []
    out.append(bg_indoor("#E2E5EA", "#AEB4BD", 400))
    out.append(rect(60, 80, 260, 150, "#C9CED6", r=4))
    for i, c in enumerate((RED, GRAY, INK, SUN, GRAY)):
        out.append(line([(90 + i * 48, 110), (90 + i * 48, 190)], c, 7))
    return out


@scene("s06-q01")
def bike_repair():
    out = garage()
    out.append(bicycle(380, 455, 1.5, RED, upside_down=True))
    man, d = person(300, 470, 1.5, skin=SKIN[1], style="short", top=ORANGE, bottom=NAVY, face=1, lean=25,
                    legs={"l": (-150, -10), "r": (-130, 10)}, arms={"l": (60, 100), "r": (70, 130)})
    out.append(d)
    hx, hy = man.at["hand_r"]
    out.append(line([(hx, hy), (hx + 26, hy - 20)], GRAY, 7) + circle(hx + 28, hy - 22, 8, GRAY))
    return svg(out)


def party(out=None):
    out = out if out is not None else []
    out.append(bg_indoor("#3A3256", "#6A5A84", 400))
    out.append(garland(0, 400, 40, seed=1) + garland(400, 800, 40, seed=2))
    for x, y, c in ((70, 170, RED), (130, 150, SUN), (690, 160, ACCENT), (745, 190, GREEN), (400, 130, VIOLET)):
        out.append(balloon(x, y, c, 1.1))
    return out


@scene("s06-q03", "s13-q04")
def dancing_party():
    out = party()
    dancers = [
        (200, dict(skin=SKIN[1], style="long", top=RED, bottom=INK, skirt=True, face=1, arms={"l": (-140, -170), "r": (60, 140)}, legs={"l": (-10, 0), "r": (30, 0)})),
        (330, dict(skin=SKIN[4], style="short", top=SUN, bottom=NAVY, face=-1, arms={"l": (-60, -140), "r": (140, 170)}, legs={"l": (-25, 0), "r": (10, 0)})),
        (480, dict(skin=SKIN[0], style="braids", top=GREEN, bottom=VIOLET, skirt=True, face=1, arms={"l": (-150, -170), "r": (150, 170)}, legs={"l": (-15, 0), "r": (15, 0)})),
        (610, dict(skin=SKIN[2], style="curly", top=ACCENT, bottom=INK, face=-1, arms={"l": (-80, -130), "r": (80, 30)}, legs={"l": (-30, 0), "r": (15, 20)})),
    ]
    for x, kw in dancers:
        _, d = person(x, 430, 1.45, **kw)
        out.append(d)
    return svg(out)


def trolley(x, y, s=1.0, full=True):
    out = ""
    if full:
        out += fruit_pile(x + 70 * s, y - 92 * s, ("apple", "banana", "orange", "lettuce"), 1.0 * s, seed=9)
        out += rect(x + 30 * s, y - 140 * s, 30 * s, 40 * s, SUN, r=3) + rect(x + 70 * s, y - 130 * s, 26 * s, 30 * s, RED, r=3) + rect(x + 100 * s, y - 150 * s, 20 * s, 50 * s, WHITE, r=3)
    out += poly([(x, y - 110 * s), (x + 150 * s, y - 110 * s), (x + 135 * s, y - 40 * s), (x + 20 * s, y - 40 * s)], "none", f'stroke="{GRAY}" stroke-width="{5 * s}"')
    for i in range(1, 6):
        out += line([(x + i * 25 * s, y - 110 * s), (x + 10 * s + i * 22 * s, y - 40 * s)], GRAY, 2 * s)
    out += line([(x, y - 110 * s), (x - 30 * s, y - 130 * s)], GRAY, 5 * s) + line([(x + 20 * s, y - 40 * s), (x + 20 * s, y - 15 * s), (x + 135 * s, y - 15 * s)], GRAY, 4 * s)
    out += circle(x + 30 * s, y - 8 * s, 8 * s, INK) + circle(x + 125 * s, y - 8 * s, 8 * s, INK)
    return out


@scene("s06-q04")
def supermarket_trolley():
    out = [bg_indoor("#EFEFEA", "#D9D6CE", 420), shelves(0, 60, 260, 340, rows=4, seed=21), shelves(540, 60, 260, 340, rows=4, seed=22)]
    out.append(path("M260,420 L360,300 L440,300 L540,420 Z", fill="#E4E1DA"))
    woman, d = person(250, 440, 1.5, skin=SKIN[2], style="bun", top=VIOLET, bottom=NAVY, face=1, pose=WALK_R,
                      arms={"l": (60, 90), "r": (70, 95)})
    out.append(d)
    hx, hy = woman.at["hand_r"]
    out.append(trolley(hx + 26, 545, 1.4))
    return svg(out)


def autumn_street(out=None):
    out = out if out is not None else []
    out.append(bg_outdoor(SIDEWALK, "#E9E1D2", 360))
    for x, c in ((90, ORANGE), (380, "#C0392B"), (690, SUN)):
        out.append(tree(x, 360, 1.2, leaves=c))
    out.append(rect(0, 480, W, 80, STREET))
    import random as _r
    rnd = _r.Random(3)
    out.append("".join(ellipse(rnd.uniform(0, W), rnd.uniform(370, 470), 7, 4, rnd.choice((ORANGE, SUN, "#C0392B"))) for _ in range(30)))
    return out


def dog_walk(kw):
    out = autumn_street()
    p, d = person(330, 420, 1.5, face=1, pose=WALK_R, arms={"l": (-25, -10), "r": (40, 60)}, **kw)
    out.append(d)
    hx, hy = p.at["hand_r"]
    out.append(dog(520, 480, 1.4, BROWN))
    out.append(path(f"M{hx},{hy} Q{(hx + 560) / 2},{hy + 60} 566,402", stroke=RED, width=3))
    return out


@scene("s07-q01")
def man_dog():
    return svg(dog_walk(dict(skin=SKIN[1], style="short", top=GREEN, bottom=NAVY, coat=True)))


@scene("s18-q01")
def woman_dog():
    return svg(dog_walk(dict(skin=SKIN[3], style="long", top=RED, bottom=INK, coat=True)))


@scene("s07-q03")
def kids_pool():
    out = [rect(0, 0, W, H, "#E7EEF5"), rect(0, 0, W, 60, "#C9D6E4")]
    for x in range(40, 800, 180):
        out.append(rect(x, 80, 140, 110, "#CFE3F5", r=6))
    out.append(rect(0, 240, W, 320, "#4FA3D9") + rect(0, 230, W, 16, WHITE))
    for y in (320, 420, 520):
        out.append(line([(0, y), (W, y)], RED, 4, 'stroke-dasharray="14 10"'))
    for x, y, c, sk in ((180, 300, SUN, 1), (420, 380, RED, 3), (620, 300, GREEN, 0)):
        out.append(circle(x, y, 26, SKIN[sk]) + path(f"M{x - 27},{y + 2} a27,27 0 0 1 54,0 z", fill=c))
        out.append(circle(x - 8, y + 6, 3, INK) + circle(x + 8, y + 6, 3, INK))
        out.append(line([(x - 30, y + 30), (x - 80, y + 10)], SKIN[sk], 12) + line([(x + 30, y + 30), (x + 70, y + 50)], SKIN[sk], 12))
        out.append(ellipse(x, y + 32, 70, 12, "#8CC6EA", 'opacity="0.8"'))
    return svg(out)


@scene("s07-q04")
def restaurant_waiter():
    out = [bg_indoor("#F0E4D6", "#A88B6A", 390), window(40, 60, 180, 160, glass="#2E3A55")]
    out.append(rect(270, 80, 120, 90, "#C97B4A", r=4) + rect(282, 92, 96, 66, "#F3D9A4", r=2))
    for x, f, kw in ((260, 1, dict(skin=SKIN[1], style="long", top=RED)), (600, -1, dict(skin=SKIN[4], style="short", hair=HAIR_BROWN, top=NAVY))):
        out.append(chair(x, 450, 1.4, facing=f))
        _, d = person(x, 446, 1.5, face=f, legs=SIT_R["legs"] if f > 0 else SIT_L["legs"], arms={"l": (-10, 30), "r": (20, 70)} if f > 0 else {"l": (-20, -70), "r": (10, -30)}, **kw)
        out.append(d)
    out.append(table(300, 450, 260, 110, top=WHITE, legs=WOOD_DARK))
    out.append(plate(380, 434, GREEN) + plate(480, 434, ORANGE))
    waiter, d = person(470, 380, 1.4, skin=SKIN[0], style="short", top=WHITE, bottom=INK, face=-1, apron=INK,
                       arms={"l": (-60, -95), "r": (40, 100)})
    out.append(d)
    hx, hy = waiter.at["hand_l"]
    out.append(plate(hx - 18, hy - 4, "#C0392B", 1.0))
    hx, hy = waiter.at["hand_r"]
    out.append(plate(hx + 18, hy - 4, SUN, 1.0))
    return svg(out)


def easel(x, y, s=1.0, painting=True):
    out = line([(x - 50 * s, y), (x, y - 260 * s)], WOOD_DARK, 8 * s) + line([(x + 50 * s, y), (x, y - 260 * s)], WOOD_DARK, 8 * s) + line([(x, y - 200 * s), (x + 10 * s, y)], WOOD_DARK, 7 * s)
    out += rect(x - 80 * s, y - 230 * s, 160 * s, 120 * s, WHITE, r=2) + rect(x - 80 * s, y - 108 * s, 160 * s, 8 * s, WOOD_DARK)
    if painting:
        out += rect(x - 72 * s, y - 222 * s, 144 * s, 60 * s, SKY) + path(f"M{x - 72 * s},{y - 140 * s} l{40 * s},{-40 * s} l{30 * s},{25 * s} l{35 * s},{-45 * s} l{41 * s},{60 * s} z", fill=GREEN) + circle(x + 40 * s, y - 200 * s, 12 * s, SUN) + rect(x - 72 * s, y - 140 * s, 144 * s, 26 * s, GRASS)
    return out


@scene("s08-q01")
def painter_easel():
    out = park(trees=((100, 1.0), (720, 1.2)))
    out.append(easel(470, 500, 1.2))
    woman, d = person(300, 430, 1.5, skin=SKIN[2], style="bun", top=TEAL, bottom=NAVY, face=1, arms={"l": (20, 60), "r": (80, 150)})
    out.append(d)
    hx, hy = woman.at["hand_r"]
    out.append(line([(hx, hy), (hx + 30, hy - 14)], WOOD_DARK, 5) + circle(hx + 32, hy - 15, 4, RED))
    lx, ly = woman.at["hand_l"]
    out.append(ellipse(lx + 6, ly, 26, 14, WOOD) + circle(lx, ly - 4, 4, RED) + circle(lx + 12, ly - 2, 4, ACCENT) + circle(lx + 20, ly + 4, 4, SUN))
    return svg(out)


@scene("s08-q02")
def police_traffic():
    out = [bg_outdoor(STREET, SKY, 300), rect(0, 220, 180, 80, "#A9B4C2"), rect(620, 200, 180, 100, "#B8AFA3")]
    out.append("".join(rect(300 + i * 40, 470, 24, 70, WHITE) for i in range(6)))
    out.append(car(30, 450, 0.9, RED) + car(560, 420, 0.8, TEAL))
    cop, d = person(420, 430, 1.55, skin=SKIN[1], style="short", top=NAVY, bottom=NAVY, face=0, hat=("cap", NAVY),
                    arms={"l": (-95, -95), "r": (175, 175)})
    out.append(d)
    sx, sy = cop.at["shoulder"]
    out.append(poly([(sx - 17, sy + 10), (sx + 17, sy + 10), (sx + 20, sy + 60), (sx - 20, sy + 60)], "#E6F05A"))
    out.append(rect(700, 160, 30, 80, INK, r=6) + circle(715, 178, 9, RED) + circle(715, 200, 9, "#555") + circle(715, 222, 9, "#555") + rect(711, 240, 8, 60, INK))
    return svg(out)


@scene("s08-q03")
def picnic():
    out = park(trees=((110, 1.4), (700, 1.2)))
    out.append(poly([(200, 440), (620, 440), (680, 530), (140, 530)], RED) + "".join(line([(200 + i * 60, 440), (140 + i * 77, 530)], WHITE, 6) for i in range(8)))
    fam = [(260, dict(skin=SKIN[1], style="short", top=ACCENT, face=1, s=1.4)), (560, dict(skin=SKIN[2], style="long", top=SUN, face=-1, s=1.4)),
           (380, dict(skin=SKIN[1], style="curly", top=GREEN, face=1, s=1.9, child=True))]
    for x, kw in fam:
        s = kw.pop("s")
        f = kw["face"]
        _, d = person(x, 470, s, legs={"l": (80 * f, 20 * f), "r": (88 * f, 0)}, arms={"l": (-10, 30), "r": (20, 70)} if f > 0 else {"l": (-20, -70), "r": (10, -30)}, **kw)
        out.append(d)
    out.append(basket(470, 490, 1.2, ("apple", "orange", "banana")))
    out.append(plate(330, 505, "#C0392B") + plate(520, 510, GREEN))
    return svg(out)


def bathroom(out=None):
    out = out if out is not None else []
    out.append(bg_indoor("#DDEFF0", "#BFD3D6", 420))
    out.append("".join(rect(x, 260, 38, 38, "none", extra='stroke="#C5DDE0" stroke-width="2"') for x in range(0, 800, 40)))
    out.append(rect(420, 40, 220, 200, "#B9C4CC", r=10) + rect(432, 52, 196, 176, "#E8F4FA", r=6))
    out.append(rect(420, 300, 240, 30, WHITE, r=6) + rect(500, 330, 80, 120, WHITE, r=4) + line([(530, 300), (530, 276), (556, 276)], GRAY, 7))
    return out


def mirror_scene(kw, s, child, reflect, sink=False):
    """Personne de dos devant le lavabo ; son visage apparaît dans le miroir."""
    out = bathroom()
    out.append(rect(420, 300, 240, 30, WHITE, r=6))
    # Reflet : tête et épaules de face, dans le miroir.
    rx, ry = 530, 150
    out.append(rect(rx - 46, ry + 40, 92, 60, kw["top"], r=24))
    out.append(circle(rx, ry, 40, kw["skin"]))
    out.append(path(f"M{rx - 41},{ry + 2} a41,41 0 0 1 82,0 q-40,-26 -82,0 z", fill=kw.get("hair", HAIR_BLACK)))
    out.append(circle(rx - 14, ry, 3.5, INK) + circle(rx + 14, ry, 3.5, INK))
    out.append(reflect(rx, ry))
    p = Person(540, 600, s, child=child, back=True, **kw)
    p.draw()
    hx, hy = p.at["head"]
    p = Person(540, 600, s, child=child, back=True, arms={"l": (-22, 10), "r": (22, -10)} if sink else {"l": (-10, -5), "r": ("to", hx + 22, hy + 10, -1)}, **kw)
    out.append(p.draw())
    return out


@scene("s08-q04", "s14-q02")
def shaving():
    def foam(rx, ry):
        return (path(f"M{rx - 30},{ry + 10} q30,46 60,0 q-8,22 -30,24 q-22,-2 -30,-24 z", fill=WHITE)
                + line([(rx + 44, ry + 40), (rx + 30, ry + 14)], ACCENT, 7) + rect(rx + 18, ry + 6, 22, 8, GRAY, r=2))
    return svg(mirror_scene(dict(skin=SKIN[1], style="short", top=TEAL, bottom=NAVY, sleeves="short"), 2.6, False, foam))


@scene("s09-q02")
def brushing_teeth():
    def brush(rx, ry):
        return (line([(rx + 40, ry + 34), (rx + 6, ry + 22)], ACCENT, 6) + rect(rx - 4, ry + 16, 14, 9, WHITE, r=2)
                + circle(rx - 8, ry + 26, 4, WHITE) + circle(rx + 2, ry + 30, 3, WHITE))
    return svg(mirror_scene(dict(skin=SKIN[2], style="short", top=SUN, bottom=ACCENT), 3.8, True, brush))


@scene("s09-q01")
def yoga():
    out = [bg_indoor("#F2EAE0", "#C9B79C", 400), window(520, 60, 200, 170), rect(80, 230, 70, 170, "#8FB38A", r=30) + rect(100, 380, 30, 20, ORANGE)]
    out.append(rect(240, 470, 340, 16, VIOLET, r=8))
    _, d = person(400, 380, 1.5, skin=SKIN[1], style="bun", top=TEAL, bottom=INK, face=1, lean=0,
                  legs={"l": (-35, -35), "r": (40, 40)}, arms={"l": (-100, -100), "r": (100, 100)})
    out.append(d)
    return svg(out)


@scene("s09-q03")
def bus_shelter():
    out = [bg_outdoor(SIDEWALK, SKY_GRAY, 340), cloud(100, 80, 1.0, "#E6E9EE"), cloud(540, 60, 1.2, "#E6E9EE"), rect(0, 470, W, 90, STREET)]
    out.append(rect(130, 140, 540, 20, INK) + rect(140, 160, 10, 300, INK) + rect(650, 160, 10, 300, INK) + rect(150, 160, 500, 300, "#CFE3F2", r=2, extra='opacity="0.45"'))
    out.append(rect(700, 150, 60, 60, ACCENT, r=8) + rect(726, 210, 8, 250, GRAY))
    out.append(path("M716,168 h28 v22 h-28 z", fill=WHITE))
    for x, kw in ((230, dict(skin=SKIN[1], style="short", top=NAVY, coat=True)), (350, dict(skin=SKIN[4], style="long", hair=HAIR_BROWN, top=RED, coat=True)),
                  (470, dict(skin=SKIN[0], style="bun", top=GREEN, coat=True)), (580, dict(skin=SKIN[3], style="short", hair=HAIR_GRAY, top=BROWN, coat=True))):
        _, d = person(x, 410, 1.35, face=1 if x < 400 else -1, **kw)
        out.append(d)
    return svg(out)


@scene("s09-q04")
def planting_tree():
    out = park(trees=((700, 1.2),))
    out.append(house(40, 360, 1.0))
    out.append(ellipse(500, 470, 60, 16, BROWN) + rect(495, 360, 10, 105, BROWN) + circle(500, 350, 30, GRASS_DARK) + circle(480, 370, 20, GRASS_DARK) + circle(520, 370, 20, GRASS_DARK))
    man, d = person(370, 430, 1.5, skin=SKIN[1], style="short", top=GREEN, bottom=BROWN, face=1, hat=("cap", SUN),
                    arms={"l": (50, 90), "r": (60, 120)})
    out.append(d)
    lx, ly = man.at["hand_l"]
    out.append(line([(lx - 10, ly - 30), (lx + 60, ly + 80)], WOOD_DARK, 7) + poly([(lx + 50, ly + 76), (lx + 80, ly + 70), (lx + 86, ly + 100), (lx + 60, ly + 108)], GRAY))
    return svg(out)


@scene("s11-q01")
def hammock():
    out = park(trees=((150, 1.3), (650, 1.3)))
    out.append(path("M160,300 Q400,470 640,300 L640,316 Q400,500 160,316 Z", fill=SUN))
    man, d = person(420, 400, 1.45, skin=SKIN[1], style="short", top=ACCENT, bottom=NAVY, face=0, lean=80, eyes="open",
                    legs={"l": (82, 92), "r": (88, 98)}, arms={"l": ("to", 365, 330, 1), "r": ("to", 385, 335, -1)})
    out.append(d)
    out.append(path("M200,330 Q400,500 600,330", fill="none", stroke=shade(SUN, 0.8), width=10))
    out.append(book(375, 330, 1.3, RED))
    return svg(out)


@scene("s11-q02")
def piano():
    out = [bg_indoor("#EDE3F2", "#C9B79C", 400), window(560, 60, 170, 160)]
    out.append(rect(150, 170, 330, 260, "#2B2B30", r=8) + rect(150, 290, 330, 30, "#3A3A40") + rect(160, 300, 310, 24, WHITE, r=2))
    out.append("".join(rect(170 + i * 22, 300, 10, 14, INK) for i in range(14) if i % 7 not in (2, 6)))
    out.append(rect(170, 430, 20, 80, "#2B2B30") + rect(440, 430, 20, 80, "#2B2B30") + rect(250, 190, 130, 80, WHITE, r=3))
    out.append(rect(520, 420, 120, 18, INK, r=4) + rect(530, 438, 10, 70, INK) + rect(620, 438, 10, 70, INK))
    _, d = person(580, 416, 2.0, child=True, skin=SKIN[1], style="braids", top=RED, bottom=NAVY, skirt=True, face=-1,
                  legs=SIT_L["legs"], arms={"l": ("to", 400, 306, -1), "r": ("to", 440, 306, -1)})
    out.append(d)
    out.append(path("M300,150 q10,-30 0,-60 M300,90 h18 v20", stroke=VIOLET, width=4) + circle(296, 152, 7, VIOLET))
    return svg(out)


@scene("s11-q03")
def cat_sofa():
    out = [bg_indoor("#E9EEF2", "#C9B79C", 400), window(80, 60, 170, 160), rect(560, 120, 140, 100, "#C97B4A", r=4) + rect(572, 132, 116, 76, SKY, r=2)]
    out.append(rect(170, 300, 460, 120, "#8E9299", r=30) + rect(130, 330, 80, 140, "#7A7E85", r=30) + rect(590, 330, 80, 140, "#7A7E85", r=30) + rect(190, 380, 420, 80, "#9CA0A7", r=16))
    out.append(rect(200, 460, 14, 30, WOOD_DARK) + rect(590, 460, 14, 30, WOOD_DARK))
    out.append(cat_sleeping(400, 392, 1.4))
    out.append(path("M500,320 q10,-12 20,0 M530,300 q8,-10 16,0", stroke=INK, width=3, extra='opacity="0.5"'))
    return svg(out)


def taxi(x, y, s=1.0):
    out = car(x, y, s, SUN)
    out += rect(x + 100 * s, y - 132 * s, 50 * s, 18 * s, INK, r=3) + rect(x + 106 * s, y - 128 * s, 38 * s, 10 * s, SUN, r=2)
    out += "".join(rect(x + (20 + i * 20) * s, y - 54 * s, 10 * s, 10 * s, INK) for i in range(10))
    return out


@scene("s11-q04")
def taxi_scene():
    out = [bg_outdoor(SIDEWALK, SKY, 330), rect(0, 120, 300, 210, "#B8AFA3"), rect(500, 90, 300, 240, "#A9B4C2"), rect(0, 430, W, 130, STREET)]
    for x in (40, 140, 220):
        out.append(window(x, 160, 50, 70))
    for x in (540, 640, 720):
        out.append(window(x, 130, 50, 70))
    out.append(taxi(300, 520, 1.6))
    out.append(poly([(400, 400), (420, 390), (440, 320), (420, 330)], shade(SUN, 0.85)))
    woman, d = person(230, 430, 1.5, skin=SKIN[2], style="long", top=VIOLET, bottom=NAVY, face=1, pose=WALK_R,
                      arms={"l": (-10, -5), "r": ("to", 395, 380, 1)})
    out.append(d)
    out.append(suitcase(150, 500, 1.1, TEAL))
    return svg(out)


@scene("s12-q01")
def washing_dishes():
    out = kitchen()
    out.append(window(320, 150, 180, 140))
    man, d = person(400, 345, 1.75, skin=SKIN[0], style="short", top=GREEN, back=True, arms={"l": ("to", 370, 345, -1), "r": ("to", 430, 345, 1)})
    out.append(d)
    out.append(rect(0, 330, W, 230, "#E5DCCB") + rect(0, 320, W, 18, "#9C9489"))
    out.append(rect(310, 320, 180, 12, "#B8C2CC", r=4))
    out.append(line([(470, 320), (470, 290), (440, 290)], GRAY, 7))
    for i in range(3):
        out.append(circle(330 + i * 14, 310, 10, WHITE, 'opacity="0.9"'))
    out.append(rect(560, 260, 120, 60, WOOD_DARK, r=4) + "".join(ellipse(580 + i * 22, 274, 6, 18, WHITE) for i in range(5)))
    return svg(out)


@scene("s12-q02")
def jogging():
    out = park(trees=((100, 1.2), (420, 1.0), (720, 1.2)))
    _, d = person(400, 410, 1.55, skin=SKIN[1], style="bun", top=RED, bottom=INK, face=1, lean=12, sleeves="short",
                  legs={"l": (-30, -85), "r": (45, 5)}, arms={"l": (-40, 30), "r": (40, 120)})
    out.append(d)
    out.append(path("M280,420 h-50 M290,450 h-70 M285,390 h-40", stroke=WHITE, width=4))
    return svg(out)


@scene("s12-q04")
def ladder_bulb():
    out = [bg_indoor(WALL, FLOOR, 410), rect(370, 0, 60, 40, WHITE, r=8)]
    out.append(line([(400, 40), (400, 70)], GRAY, 4) + circle(400, 84, 16, "#FFF6CC"))
    out.append(line([(310, 520), (360, 210)], GRAY, 10) + line([(490, 520), (440, 210)], GRAY, 10) + "".join(line([(310 + i * 8, 520 - i * 50), (490 - i * 8, 520 - i * 50)], GRAY, 7) for i in range(1, 7)))
    man, d = person(400, 230, 1.45, skin=SKIN[1], style="short", top=TEAL, bottom=NAVY, face=0,
                    arms={"l": (-10, -5), "r": ("to", 404, 100, -1)}, legs={"l": (-6, 0), "r": (6, 0)})
    out.append(d)
    out.append(circle(410, 98, 13, "#FFF6CC") + rect(404, 80, 12, 10, GRAY))
    return svg(out)


@scene("s13-q02")
def skateboard():
    out = park(trees=((100, 1.2), (720, 1.2)))
    out.append(path("M480,520 Q600,520 640,440 L800,440 L800,560 L480,560 Z", fill="#C3C8CF"))
    _, d = person(360, 400, 1.6, skin=SKIN[2], style="short", top=ORANGE, bottom=NAVY, face=1, hat=("helmet", ACCENT), lean=-5,
                  legs={"l": (-25, 10), "r": (25, -5)}, arms={"l": (-80, -60), "r": (80, 60)})
    out.append(d)
    out.append(rect(290, 482, 150, 10, RED, r=5) + circle(310, 498, 8, INK) + circle(420, 498, 8, INK))
    return svg(out)


@scene("s13-q03")
def nurse_thermometer():
    out = exam_room()
    out.append(rect(100, 390, 300, 40, WHITE, r=8) + rect(100, 300, 20, 130, GRAY) + rect(110, 430, 14, 70, GRAY) + rect(380, 430, 14, 70, GRAY))
    kid, d = person(260, 390, 2.0, child=True, skin=SKIN[1], style="curly", top=SUN, bottom=NAVY, face=1, legs={"l": (40, 5), "r": (35, 0)})
    out.append(d)
    kx, ky = kid.at["head"]
    nurse, d = person(480, 430, 1.5, skin=SKIN[3], style="bun", top=TEAL, bottom=TEAL, face=-1, arms={"l": ("to", kx + 34, ky + 10, 1), "r": (10, 0)})
    out.append(d)
    out.append(line([(kx + 34, ky + 10), (kx + 18, ky + 14)], WHITE, 6) + rect(kx + 30, ky + 2, 10, 12, ACCENT, r=2))
    return svg(out)


@scene("s14-q03")
def soccer():
    out = [bg_outdoor(GRASS, SKY, 300), cloud(500, 60)]
    out.append(rect(620, 200, 8, 120, WHITE) + rect(780, 200, 8, 120, WHITE) + rect(620, 196, 168, 8, WHITE))
    out.append(path("M0,430 Q400,400 800,430", stroke=WHITE, width=4))
    kids = [(200, dict(skin=SKIN[1], top=RED, face=1)), (340, dict(skin=SKIN[4], top=ACCENT, face=1, style="long", hair=HAIR_BROWN)), (560, dict(skin=SKIN[2], top=RED, face=-1, style="braids"))]
    for x, kw in kids:
        f = kw["face"]
        legs = {"l": (-30 * f, -85 * f), "r": (45 * f, 5 * f)} if f > 0 else {"l": (45 * f, 5 * f), "r": (-30 * f, -85 * f)}
        _, d = person(x, 440, 2.0, child=True, bottom=WHITE, legs=legs, arms={"l": (-50, -10), "r": (50, 100)}, lean=8 * f, **kw)
        out.append(d)
    out.append(circle(450, 500, 20, WHITE, f'stroke="{INK}" stroke-width="3"') + poly([(450, 490), (459, 497), (456, 507), (444, 507), (441, 497)], INK))
    return svg(out)


@scene("s15-q01")
def fishing():
    out = [rect(0, 0, W, 300, SKY), path("M0,300 L180,200 L330,300 Z", fill="#9DB8A8"), path("M250,300 L470,170 L700,300 Z", fill="#8AA898"),
           rect(0, 300, W, 260, WATER), path("M0,430 Q200,410 340,440 L340,560 L0,560 Z", fill=GRASS)]
    out.append(rect(60, 380, 160, 16, WOOD) + rect(80, 396, 10, 40, WOOD_DARK) + rect(190, 396, 10, 40, WOOD_DARK))
    man, d = person(160, 376, 1.5, skin=SKIN[1], style="short", top=GREEN, bottom=BROWN, face=1, hat=("cap", ORANGE),
                    legs=SIT_R["legs"], arms={"l": (40, 100), "r": (50, 110)})
    out.append(d)
    hx, hy = man.at["hand_r"]
    out.append(line([(hx - 10, hy + 6), (hx + 220, hy - 140)], WOOD_DARK, 5))
    out.append(path(f"M{hx + 220},{hy - 140} Q{hx + 280},{hy - 60} {hx + 300},{hy + 60}", stroke=GRAY, width=1.5))
    out.append(circle(hx + 300, hy + 62, 7, RED) + ellipse(hx + 300, hy + 70, 26, 5, "#5E9BC9"))
    return svg(out)


@scene("s15-q02")
def baking_cake():
    out = kitchen()
    woman, d = person(400, 318, 1.75, skin=SKIN[1], style="bun", top=VIOLET, apron=WHITE, face=0,
                      arms={"l": ("to", 380, 300, -1), "r": ("to", 420, 270, 1)})
    out.append(d)
    out.append(rect(0, 330, W, 230, "#E5DCCB") + rect(0, 320, W, 18, "#9C9489"))
    out.append(path("M330,290 h140 q-10,50 -70,50 q-60,0 -70,-50 z", fill="#E8EEF5") + ellipse(400, 290, 70, 12, "#F3D9A4"))
    out.append(line([(420, 270), (400, 296)], WOOD_DARK, 6))
    out.append(ellipse(540, 310, 14, 18, "#F6EBDD") + ellipse(570, 312, 14, 18, "#F6EBDD") + ellipse(600, 310, 14, 18, "#F6EBDD"))
    out.append(rect(220, 250, 70, 70, WHITE, r=6) + rect(232, 270, 46, 10, GRAY, r=2))
    return svg(out)


@scene("s15-q04")
def cinema_queue():
    out = [bg_indoor("#3A2E3F", "#7A5C55", 400)]
    for x, c in ((60, RED), (230, ACCENT), (570, SUN)):
        out.append(rect(x, 60, 130, 180, WHITE, r=4) + rect(x + 8, 68, 114, 164, c, r=2) + circle(x + 65, 130, 30, shade(c, 0.7)))
    out.append(rect(420, 260, 360, 170, "#5A3E3A", r=6) + rect(460, 280, 160, 90, "#2B1F22", r=4) + rect(470, 290, 140, 70, "#E8D9B0", r=3))
    out.append(circle(540, 320, 12, SKIN[1]))
    for i, (x, kw) in enumerate(((380, dict(skin=SKIN[1], style="long", top=RED)), (260, dict(skin=SKIN[4], style="short", hair=HAIR_BROWN, top=GREEN)),
                                 (140, dict(skin=SKIN[0], style="bun", top=SUN)), (30, dict(skin=SKIN[2], style="short", top=ACCENT)))):
        _, d = person(x, 440, 1.45, face=1, **kw)
        out.append(d)
    return svg(out)


@scene("s16-q02")
def guitar():
    out = [bg_indoor("#E8E1F0", FLOOR, 400), window(560, 60, 170, 160)]
    out.append(rect(330, 430, 100, 16, INK, r=6) + line([(345, 446), (330, 520)], INK, 8) + line([(415, 446), (430, 520)], INK, 8))
    man, d = person(380, 428, 1.5, skin=SKIN[1], style="curly", top=ORANGE, bottom=NAVY, face=1, legs=SIT_R["legs"],
                    arms={"l": ("to", 470, 330, -1), "r": ("to", 395, 390, 1)})
    out.append(d)
    out.append(group([ellipse(400, 390, 40, 30, WOOD) + ellipse(370, 392, 30, 26, WOOD) + circle(398, 388, 9, INK)
                      + rect(420, 380, 100, 12, WOOD_DARK, r=3) + rect(515, 376, 22, 20, WOOD_DARK, r=4)], "rotate(-25 400 390)"))
    _, d2 = person(380, 428, 1.5, skin=SKIN[1], style="curly", top=ORANGE, bottom=NAVY, face=1, legs=SIT_R["legs"], arms={"l": ("to", 470, 330, -1), "r": ("to", 395, 390, 1)})
    out.append(circle(man.at["hand_r"][0], man.at["hand_r"][1], 9, SKIN[1]))
    out.append(path("M560,280 q10,-30 0,-60 h18 v16", stroke=VIOLET, width=4) + circle(556, 282, 7, VIOLET))
    return svg(out)


@scene("s16-q03")
def jump_rope():
    out = [bg_outdoor("#C9B79C", SKY, 330), rect(0, 160, W, 170, "#D9A07B"), cloud(120, 60)]
    for x in (60, 240, 420, 600):
        out.append(window(x, 190, 100, 90))
    girl, d = person(400, 400, 2.2, child=True, skin=SKIN[1], style="braids", top=VIOLET, bottom=SUN, skirt=True, face=0,
                     arms={"l": (-40, -60), "r": (40, 60)}, legs={"l": (-5, 10), "r": (5, -10)})
    out.append(d)
    lx, ly = girl.at["hand_l"]
    rx, ry = girl.at["hand_r"]
    out.append(path(f"M{lx},{ly} Q400,{ly + 230} {rx},{ry}", stroke=RED, width=4))
    out.append(ellipse(400, 520, 60, 8, "#B09A7E"))
    return svg(out)


@scene("s16-q04")
def plane_stairs():
    out = [bg_outdoor("#9EA6B0", SKY, 360), cloud(80, 70), cloud(560, 50, 0.8)]
    out.append(path("M0,140 h640 q100,0 140,60 q-40,60 -140,60 h-640 z", fill=WHITE) + rect(0, 180, 640, 14, ACCENT))
    out.append("".join(circle(60 + i * 50, 170, 10, SKY_GRAY) for i in range(10)))
    out.append(rect(420, 150, 60, 100, "#DDE3EA", r=6))
    out.append(poly([(300, 500), (440, 250), (470, 250), (340, 500)], GRAY) + "".join(line([(310 + i * 13, 480 - i * 24), (345 + i * 13, 480 - i * 24)], INK, 3) for i in range(10)))
    for x, y, kw in ((370, 380, dict(skin=SKIN[1], style="short", top=NAVY)), (320, 470, dict(skin=SKIN[2], style="long", top=RED)), (420, 290, dict(skin=SKIN[4], style="short", hair=HAIR_BROWN, top=GREEN))):
        _, d = person(x, y, 1.0, face=1, back=True, legs={"l": (-5, 0), "r": (30, 10)}, **kw)
        out.append(d)
    return svg(out)


RUN_R = {"legs": {"l": (-30, -85), "r": (45, 5)}, "arms": {"l": (-40, 30), "r": (40, 120)}, "lean": 12}


@scene("s17-q01")
def running_rain():
    out = [rect(0, 0, W, 360, SKY_GRAY), rect(0, 360, W, 120, SIDEWALK), rect(0, 480, W, 80, STREET)]
    out.append(rect(0, 100, 260, 260, "#A9B4C2") + rect(560, 140, 240, 220, "#B8AFA3"))
    for x in (30, 120, 200):
        out.append(window(x, 140, 46, 64, glass="#E1E8F2"))
    out.append(ellipse(250, 440, 70, 9, "#AEB8C4") + ellipse(600, 455, 60, 8, "#AEB8C4"))
    _, d = person(400, 380, 1.55, skin=SKIN[1], style="short", top=ACCENT, bottom=INK, face=1, coat=True, **RUN_R)
    out.append(d)
    out.append(rain(seed=31, n=100))
    return svg(out)


def mall(out=None):
    out = out if out is not None else []
    out.append(bg_indoor("#F1EEE9", "#DCD5CA", 400))
    for x, c in ((20, RED), (290, TEAL), (560, VIOLET)):
        out.append(rect(x, 80, 230, 280, WHITE, r=4) + rect(x, 80, 230, 40, c) + rect(x + 20, 140, 190, 200, "#DDE9F3", r=2))
        out.append(rect(x + 50, 200, 40, 100, shade(c, 1.4), r=6) + rect(x + 130, 220, 40, 80, shade(c, 1.2), r=6))
    return out


def shopping_bag(x, y, c, s=1.0):
    return path(f"M{x - 18 * s},{y} h{36 * s} l{4 * s},{44 * s} h{-44 * s} z", fill=c) + path(f"M{x - 9 * s},{y} q{9 * s},{-18 * s} {18 * s},0", stroke=INK, width=2.5 * s)


@scene("s17-q02")
def shopping_bags():
    out = mall()
    woman, d = person(400, 430, 1.55, skin=SKIN[1], style="long", top=SUN, bottom=NAVY, face=1, pose=WALK_R,
                      arms={"l": (-30, -20), "r": (30, 20)})
    out.append(d)
    lx, ly = woman.at["hand_l"]
    rx, ry = woman.at["hand_r"]
    out.append(shopping_bag(lx - 8, ly + 4, RED, 1.3) + shopping_bag(lx + 14, ly + 8, ACCENT, 1.1) + shopping_bag(rx + 8, ry + 4, GREEN, 1.3) + shopping_bag(rx - 12, ry + 10, ORANGE, 1.0))
    return svg(out)


@scene("s17-q04")
def washing_hands():
    def hands(rx, ry):
        return circle(rx - 10, ry + 60, 10, SKIN[3]) + circle(rx + 10, ry + 60, 10, SKIN[3]) + "".join(circle(rx + dx, ry + 50 + dy, 5, WHITE) for dx, dy in ((-16, 0), (0, -6), (14, -2), (6, 8)))
    out = mirror_scene(dict(skin=SKIN[3], style="braids", top=RED, bottom=NAVY), 3.6, True, hands, sink=True)
    out.append(line([(560, 300), (560, 330)], WATER, 6, 'opacity="0.8"'))
    out.append(rect(620, 284, 22, 16, SUN, r=3) + rect(626, 278, 10, 8, WHITE, r=2))
    return svg(out)


@scene("s18-q02")
def painting_wall():
    out = [bg_indoor("#F2EDE4", "#C8BBA8", 410), rect(0, 0, 420, 410, "#3D7BD9")]
    out.append(path("M420,0 v410 l14,-30 l-14,-40 l12,-60 l-12,-80 l14,-70 l-14,-60 l10,-70 z", fill="#3D7BD9"))
    out.append(rect(560, 470, 90, 60, GRAY, r=4) + ellipse(605, 470, 45, 10, "#3D7BD9"))
    man, d = person(500, 420, 1.55, skin=SKIN[0], style="short", top="#7C8BA6", bottom="#7C8BA6", face=-1, coat=True,
                    arms={"l": ("to", 420, 230, 1), "r": (10, 5)})
    out.append(d)
    hx, hy = man.at["hand_l"]
    out.append(line([(hx, hy), (hx - 10, hy - 60)], GRAY, 6) + rect(hx - 40, hy - 74, 60, 20, "#2F64BD", r=8))
    sx, sy = man.at["shoulder"]
    out.append(line([(sx - 10, sy + 4), (sx - 12, sy + 40)], "#7C8BA6", 6) + line([(sx + 10, sy + 4), (sx + 12, sy + 40)], "#7C8BA6", 6))
    return svg(out)


@scene("s18-q03")
def school_bus():
    out = [bg_outdoor(SIDEWALK, SKY, 330), cloud(60, 60), tree(740, 340, 1.1), rect(0, 460, W, 100, STREET)]
    out.append(bus(200, 500, 1.3, SUN))
    out.append(rect(218, 330, 62, 150, "#3B4A6B", r=4))
    for x, y, kw in ((240, 455, dict(skin=SKIN[1], top=RED, style="short")), (150, 470, dict(skin=SKIN[4], top=ACCENT, style="long", hair=HAIR_BROWN)), (70, 470, dict(skin=SKIN[2], top=GREEN, style="braids"))):
        k, d = person(x, y, 2.0, child=True, back=True, face=1, legs={"l": (-5, 0), "r": (25, 10)}, **kw)
        out.append(d)
        sx, sy = k.at["shoulder"]
        out.append(rect(sx - 22, sy + 2, 44, 46, [ORANGE, VIOLET, TEAL][x % 3], r=10))
    return svg(out)


def monument(x, y, s=1.0):
    return (rect(x - 120 * s, y - 40 * s, 240 * s, 40 * s, "#C9BFAE") + rect(x - 100 * s, y - 220 * s, 200 * s, 180 * s, "#DCD3C3")
            + path(f"M{x - 60 * s},{y - 40 * s} v{-110 * s} a{60 * s},{60 * s} 0 0 1 {120 * s},0 v{110 * s} z", fill="#9DB1C8")
            + rect(x - 120 * s, y - 250 * s, 240 * s, 30 * s, "#C9BFAE") + poly([(x - 120 * s, y - 250 * s), (x + 120 * s, y - 250 * s), (x, y - 310 * s)], "#B9AE9A"))


@scene("s18-q04")
def tourist_photo():
    out = [bg_outdoor("#D8CDBA", SKY, 360), cloud(80, 50), monument(560, 380, 1.1)]
    woman, d = person(230, 430, 1.55, skin=SKIN[4], style="long", hair=HAIR_BLOND, top=TEAL, bottom=NAVY, face=1, hat=("cap", RED),
                      arms={"l": ("to", 280, 300, -1), "r": ("to", 272, 318, 1)})
    out.append(d)
    out.append(rect(266, 290, 40, 28, INK, r=5) + circle(300, 304, 9, GRAY) + rect(270, 284, 12, 8, INK, r=2))
    out.append(path("M330,300 l40,-12 M330,306 l44,4 M330,312 l40,18", stroke=SUN, width=3))
    return svg(out)


@scene("s19-q01")
def plane_sleep():
    out = [rect(0, 0, W, H, "#E9EDF2")]
    out.append(rect(90, 70, 190, 270, "#D5DCE4", r=90) + rect(112, 98, 146, 214, "#8FB8E6", r=70) + cloud(135, 230, 0.7))
    out.append(rect(290, 120, 230, 320, "#3A4A6B", r=30) + rect(530, 120, 230, 320, "#3A4A6B", r=30))
    man, d = person(380, 400, 1.6, skin=SKIN[1], style="short", top=ORANGE, bottom=NAVY, face=-1, lean=34, eyes="closed",
                    legs={"l": (-70, 0), "r": (-80, 0)}, arms={"l": (40, 80), "r": (50, 90)})
    out.append(d)
    out.append(rect(440, 380, 110, 50, "#4D5E80", r=10))
    hx, hy = man.at["head"]
    out.append(path(f"M{hx + 40},{hy - 50} h18 l-18,18 h18 M{hx + 70},{hy - 80} h12 l-12,12 h12", stroke=WHITE, width=3))
    return svg(out)


@scene("s19-q02")
def cutting_vegetables():
    out = kitchen()
    woman, d = person(400, 318, 1.75, skin=SKIN[2], style="braids", top=RED, apron=WHITE, face=0,
                      arms={"l": ("to", 360, 306, -1), "r": ("to", 440, 300, 1)})
    out.append(d)
    out.append(rect(0, 330, W, 230, "#E5DCCB") + rect(0, 320, W, 18, "#9C9489"))
    out.append(rect(300, 306, 200, 16, WOOD, r=4))
    for i in range(5):
        out.append(rect(320 + i * 14, 296, 10, 10, ORANGE, r=2))
    out.append(path("M344,300 l60,-6 v8 z", fill=ORANGE) + circle(470, 296, 14, "#E9DCC9") + path("M466,282 q4,-10 8,0", stroke=GREEN, width=3))
    out.append(line([(440, 300), (468, 282)], GRAY, 6))
    out.append(circle(560, 300, 16, "#E9DCC9") + circle(590, 300, 16, "#E9DCC9") + "".join(rect(620 + i * 18, 294, 30, 10, ORANGE, r=5) for i in range(2)))
    return svg(out)


@scene("s19-q04")
def suit_umbrella():
    out = [rect(0, 0, W, 360, "#BCC6D3"), cloud(80, 70, 1.2, "#9AA6B5"), cloud(520, 50, 1.4, "#9AA6B5"), rect(0, 360, W, 200, SIDEWALK)]
    out.append(rect(560, 120, 240, 240, "#A9B4C2") + rect(0, 160, 200, 200, "#B8AFA3"))
    man, d = person(400, 410, 1.55, skin=SKIN[0], style="short", top=INK, bottom=INK, face=1, coat=True,
                    arms={"l": (-15, -8), "r": (35, 150)})
    out.append(d)
    hx, hy = man.at["hand_r"]
    out.append(umbrella(hx, hy + 6, 1.2, INK, tilt=-8))
    out.append(rain(seed=41, n=26, area=(0, 0, W, 520)))
    return svg(out)


@scene("s20-q01")
def skiing():
    out = [rect(0, 0, W, H, "#CFE0F5"), path("M0,250 L200,120 L380,240 L560,90 L800,230 L800,560 L0,560 Z", fill="#E6EEF8"), path("M0,260 L800,500 L800,560 L0,560 Z", fill=SNOW)]
    out.append(pine(120, 300, 0.9, snow=True) + pine(690, 520, 1.0, snow=True))
    woman, d = person(380, 330, 1.55, skin=SKIN[1], style="long", top=RED, bottom=NAVY, face=1, lean=18, coat=True, hat=("helmet", WHITE),
                      legs={"l": (25, -10), "r": (35, -5)}, arms={"l": (-30, 40), "r": (40, 70)})
    out.append(d)
    for fx, fy in (woman.at["foot_l"], woman.at["foot_r"]):
        out.append(line([(fx - 50, fy - 10), (fx + 60, fy + 26)], ACCENT, 6))
    for hx, hy in (woman.at["hand_l"], woman.at["hand_r"]):
        out.append(line([(hx, hy), (hx - 40, hy + 80)], GRAY, 4))
    out.append(path("M150,300 Q250,340 330,420", stroke="#DCE6F2", width=6))
    return svg(out)


@scene("s20-q02")
def car_wash():
    out = [bg_outdoor("#B9BEC6", SKY, 330), house(40, 340, 1.0, roof="#5A6472"), tree(720, 340, 1.0)]
    out.append(car(260, 480, 1.6, "#C0392B"))
    man, d = person(250, 430, 1.5, skin=SKIN[1], style="short", top=SUN, bottom=NAVY, face=1, sleeves="short",
                    arms={"l": (-10, -5), "r": ("to", 330, 380, 1)})
    out.append(d)
    out.append(rect(318, 370, 28, 18, SUN, r=4))
    out.append(path("M150,510 h56 l-6,-50 h-44 z", fill=GRAY) + path("M156,460 q22,-30 44,0", stroke=INK, width=3) + ellipse(178, 462, 22, 6, "#E8F4FA"))
    out.append("".join(circle(330 + dx, 360 + dy, 7, WHITE, 'opacity="0.9"') for dx, dy in ((-20, 0), (10, -14), (30, 6), (-4, 22), (24, 30))))
    return svg(out)


@scene("s20-q03")
def library():
    out = [bg_indoor("#EDE6DA", "#BFA98A", 400), shelves(0, 40, 800, 330, rows=4, seed=41)]
    for x, f, kw in ((230, 1, dict(skin=SKIN[1], style="short", top=ACCENT)), (330, 1, dict(skin=SKIN[4], style="long", hair=HAIR_BROWN, top=SUN)),
                     (480, -1, dict(skin=SKIN[0], style="bun", top=GREEN)), (580, -1, dict(skin=SKIN[2], style="curly", top=RED))):
        out.append(chair(x, 450, 1.3, facing=f))
        _, d = person(x, 446, 1.4, face=f, legs=SIT_R["legs"] if f > 0 else SIT_L["legs"],
                      arms={"l": (-10, 40), "r": (30, 80)} if f > 0 else {"l": (-30, -80), "r": (10, -40)}, **kw)
        out.append(d)
    out.append(table(170, 450, 470, 110))
    for x, c in ((270, RED), (370, ACCENT), (440, GREEN), (540, SUN)):
        out.append(book(x, 434, 1.2, c))
    out.append(rect(400, 400, 30, 36, VIOLET, r=2) + rect(398, 380, 34, 20, ORANGE, r=2))
    return svg(out)
