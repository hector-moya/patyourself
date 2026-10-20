import { act, render, renderHook } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { __resetSpriteClock, useSpriteClock } from '@/hooks/use-sprite-clock';

import { ANIMATIONS } from './companion-animations';
import { CompanionRoom, roomSize, WOODPILE_MAX_H } from './companion-room';
import { bag, companion } from './companion.fixture';
import { CHEST_CELL, nodeCell, SCENES, sceneFor } from './scenes';

/**
 * The foliage reads the shared clock, which is a module-level singleton, so
 * these tests drive requestAnimationFrame by hand rather than waiting on real
 * frames — the same harness `use-sprite-clock.test.ts` uses. Stubbed for the
 * whole file, not just the foliage block: every forest render subscribes, and
 * a subscription left running would outlive the test that made it.
 */
let pending: FrameRequestCallback[] = [];
let handle = 0;

function tick(now: number): void {
    const due = pending;
    pending = [];

    act(() => {
        for (const callback of due) {
            callback(now);
        }
    });
}

beforeEach(() => {
    pending = [];
    handle = 0;

    vi.stubGlobal(
        'requestAnimationFrame',
        (callback: FrameRequestCallback): number => {
            pending.push(callback);

            return ++handle;
        },
    );
    vi.stubGlobal('cancelAnimationFrame', vi.fn());
});

afterEach(() => {
    __resetSpriteClock();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

/**
 * A whole day, in the same shape as `config('companion.room')`, for the tests
 * that need four parts to tell apart.
 *
 * Passed explicitly rather than folded into the shared fixture: that default
 * has only three parts, and the `partOfDay` tests below depend on hour 6
 * wrapping to `night` because no `sunrise` entry exists to claim it.
 */
const FULL_DAY = {
    sunrise: {
        from: 5,
        wall: '#F2E0D0',
        window: '#F0B98A',
        light: '#F4A15C',
        dim: 0.18,
    },
    day: {
        from: 8,
        wall: '#EFE6D6',
        window: '#B9D5E4',
        light: '#FFFFFF',
        dim: 0,
    },
    dusk: {
        from: 18,
        wall: '#E7D2BE',
        window: '#E9A468',
        light: '#E2762F',
        dim: 0.22,
    },
    night: {
        from: 21,
        wall: '#2F3A40',
        window: '#1A2530',
        light: '#2B3F6B',
        dim: 0.42,
    },
};

function room(overrides = {}, hour = 12, props = {}) {
    return render(
        <CompanionRoom
            companion={companion(overrides)}
            animation="idle"
            frame={0}
            hour={hour}
            {...props}
        />,
    ).container;
}

describe('CompanionRoom', () => {
    it('renders nothing before Blob exists', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ features: [], unlocks: [] })}
                animation="idle"
                frame={0}
            />,
        );

        expect(container).toBeEmptyDOMElement();
    });

    it('stands Blob on the floor of a room with a window', () => {
        const container = room({ features: ['blob', 'legs'] });

        expect(container.querySelector('.blob-room')).not.toBeNull();
        expect(container.querySelector('.blob-body')).not.toBeNull();
    });

    /**
     * The cheapest liveness in the feature: the room looks different at
     * breakfast and at dinner without the user doing anything.
     */
    it('tints the wall and window by the time of day', () => {
        const day = room({}, 12);
        const night = room({}, 23);

        expect(
            day.querySelector('.blob-room')?.getAttribute('data-part-of-day'),
        ).toBe('day');
        expect(
            night.querySelector('.blob-room')?.getAttribute('data-part-of-day'),
        ).toBe('night');

        expect(day.innerHTML).toContain('#EFE6D6');
        expect(night.innerHTML).toContain('#2F3A40');
        expect(night.innerHTML).not.toContain('#EFE6D6');
    });

    it('puts an earned object in the room', () => {
        const container = room({ room_objects: ['bookshelf'] });

        expect(
            container.querySelector('[data-room-object="bookshelf"]'),
        ).not.toBeNull();
    });

    /**
     * The rule the whole room turns on. An unearned object is not drawn greyed
     * out, not silhouetted and not as an empty slot — a room with two things
     * and six grey outlines is a task list.
     */
    it('never draws an object that has not been earned', () => {
        const container = room({ room_objects: [] });

        expect(container.querySelector('[data-room-object]')).toBeNull();
        expect(container.querySelectorAll('[data-room-object]')).toHaveLength(
            0,
        );
    });

    it('skips a room object no dictionary entry draws yet', () => {
        const container = room({ room_objects: ['aquarium'] });

        expect(container.querySelector('[data-room-object]')).toBeNull();
        expect(container.querySelector('.blob-body')).not.toBeNull();
    });

    /**
     * The other half of the same requirement: a room with no parts at all
     * must not throw. Every colour the compositor reads comes off the palette
     * for the current part, so without a fallback palette this is not a room
     * drawn in the wrong colours — it is a screen that renders nothing at
     * all, at 3am on the day someone empties the config block.
     *
     * Drawn indoors on purpose: the cabin is the scene that reads `wall` and
     * `window` off the palette, so it is where a missing one is fatal.
     */
    it('still draws the room when the config names no parts at all', () => {
        const container = room(
            { scene: 'cabin', room: {}, room_objects: ['bookshelf'] },
            23,
        );

        expect(
            container
                .querySelector('.blob-room')
                ?.getAttribute('data-part-of-day'),
        ).toBe('day');
        expect(container.querySelector('.blob-body')).not.toBeNull();
        expect(
            container.querySelector('.room-object--bookshelf'),
        ).not.toBeNull();
        // The fallback palette is a daylit one, so nothing is washed and the
        // wall is the colour `day` would have given it.
        expect(container.innerHTML).toContain('#EFE6D6');
        expect(container.querySelector('.scene-light')).toBeNull();
    });
});

describe('scenes', () => {
    it('draws the forest backdrop for a record that is still outside', () => {
        // room_objects is set here (rather than left at the fixture's
        // default empty list) so this is a real test of the guard: without
        // it, the bookshelf assertion below would pass whether or not the
        // forest actually excludes ROOM_OBJECTS.
        const container = room({
            scene: 'forest',
            room_objects: ['bookshelf'],
        });

        expect(container.querySelector('.scene-backdrop')).not.toBeNull();
        expect(container.querySelector('.room-object--bookshelf')).toBeNull();
    });

    it('draws the room, with everything in it, for a record that is indoors', () => {
        const container = room({
            scene: 'cabin',
            room_objects: ['bookshelf'],
        });

        expect(
            container.querySelector('.room-object--bookshelf'),
        ).not.toBeNull();
    });

    /**
     * The `!indoors` gate, pinned on purpose rather than by coincidence.
     *
     * Removing it did already redden `tints the wall and window by the time
     * of day`, but only because `SCENES.cabin.base` happens to be the same
     * hex as the day wall and that test asserts night contains no `#EFE6D6`.
     * Give the cabin any other base colour and the gate goes unguarded.
     *
     * So the shape is asserted instead of the colour: outdoors the scene lays
     * a rect over the room's whole viewBox, and indoors the wall stops at the
     * floor. Nothing that fills the full 144×114 belongs in the cabin except
     * the light, which is excluded by name and is not drawn at noon anyway.
     */
    it('lays no backdrop and no scene base over the cabin, whatever colour the cabin is', () => {
        const container = room(
            { scene: 'cabin', room_objects: ['bookshelf'] },
            12,
        );

        expect(container.querySelector('.scene-backdrop')).toBeNull();

        const fullBleed = [...container.querySelectorAll('rect')].filter(
            (rect) =>
                rect.getAttribute('x') === '-72' &&
                rect.getAttribute('y') === '-38' &&
                rect.getAttribute('width') === '144' &&
                rect.getAttribute('height') === '114' &&
                !rect.classList.contains('scene-light'),
        );

        expect(fullBleed).toHaveLength(0);
        // The room is still drawn, so this is not passing on an empty render.
        expect(
            container.querySelector('.room-object--bookshelf'),
        ).not.toBeNull();
    });

    /**
     * The only accessibility copy this branch adds, and it shipped green
     * against a label that said `at home` in the clearing.
     */
    it('says which of the two places Blob is in, in the label', () => {
        const outside = room({ scene: 'forest' })
            .querySelector('.blob-room')
            ?.getAttribute('aria-label');
        const inside = room({ scene: 'cabin' })
            .querySelector('.blob-room')
            ?.getAttribute('aria-label');

        expect(outside).toMatch(/, outside$/);
        expect(inside).toMatch(/, at home$/);
        expect(outside).not.toBe(inside);
    });

    /**
     * Every other test in this file renders the forest (if at all) at noon,
     * so a renamed part, a dropped one, or two parts silently pointed at the
     * same PNG would all ship unnoticed — the reader would just see flat
     * green at night. This walks the whole day and checks both that a
     * backdrop actually loads at each part and that no two parts show the
     * same art.
     */
    it('draws a distinct backdrop for every part of the day, not just noon', () => {
        const hrefs = [6, 12, 19, 23].map((hour) => {
            const backdrop = room(
                { scene: 'forest', room: FULL_DAY },
                hour,
            ).querySelector('.scene-backdrop');

            expect(backdrop).not.toBeNull();

            return backdrop?.getAttribute('href');
        });

        expect(new Set(hrefs).size).toBe(4);
    });
});

describe('foliage', () => {
    /**
     * The placements are derived from the room's own grid and written up in
     * `scenes/README.md`, and until here they were pinned only at the data
     * end: `scenes.test.ts` checks the registry's numbers are in bounds and
     * never that any of them reaches the DOM. A layer drawn at the origin, off
     * a sheet that does not exist, or with its cell squared off is a picture
     * problem that no arithmetic notices.
     *
     * Every expected value is read back out of the registry entry, so this
     * cannot drift from `scenes.ts` — it says the drawing agrees with the
     * declaration, not that either equals some number copied here. `width` and
     * `height` are asserted separately and in that order because the failure
     * worth catching is the two swapped, which a pair compared as a set would
     * miss. The sheet spans every frame it has, because a sheet drawn one cell
     * wide leaves the window sitting on a stretched frame 0 forever.
     */
    it('draws every layer the scene declares', () => {
        const container = room({ scene: 'forest' });
        const drawn = [...container.querySelectorAll('.scene-foliage')];

        // A count against an empty list is `expect(0).toBe(0)`. The list has
        // to have something in it for the comparison below to mean anything.
        expect(SCENES.forest.foliage.length).toBeGreaterThan(0);
        expect(drawn).toHaveLength(SCENES.forest.foliage.length);

        SCENES.forest.foliage.forEach((layer, index) => {
            const node = drawn[index];
            const image = node.querySelector('image');
            const [cellWidth, cellHeight] = layer.cell;

            expect(node.getAttribute('x')).toBe(String(layer.at[0]));
            expect(node.getAttribute('y')).toBe(String(layer.at[1]));
            expect(node.getAttribute('width')).toBe(String(cellWidth));
            expect(node.getAttribute('height')).toBe(String(cellHeight));

            expect(image?.getAttribute('href')).toBe(layer.sheet);
            expect(image?.getAttribute('width')).toBe(
                String(ANIMATIONS[layer.animation].frames * cellWidth),
            );
            expect(image?.getAttribute('height')).toBe(String(cellHeight));
        });
    });

    /**
     * Replaces a `draws none indoors` that could not be made red: the cabin's
     * foliage list is empty, so drawing nothing indoors is what the data does
     * on its own and the `!indoors` gate could be deleted with the whole suite
     * still green.
     *
     * What is worth asserting is the mechanism rather than the cabin's current
     * emptiness — the component draws the list belonging to the scene the
     * record names, whichever scene that is. Both counts are read from
     * `sceneFor`, so this keeps its meaning on the day E3 hands the cabin a
     * lamp flame to flicker, where "none indoors" would have to be deleted.
     */
    it("draws the foliage its own scene declares, and no other scene's", () => {
        for (const name of ['forest', 'cabin']) {
            expect(
                room({ scene: name }).querySelectorAll('.scene-foliage'),
            ).toHaveLength(sceneFor(name).foliage.length);
        }

        // Two scenes that declared the same number of layers would let a
        // component drawing one scene's list everywhere pass the loop above.
        expect(sceneFor('forest').foliage.length).toBeGreaterThan(0);
        expect(sceneFor('forest').foliage.length).not.toBe(
            sceneFor('cabin').foliage.length,
        );
    });

    /**
     * The wind comes from the shared clock, not from the `frame` prop this
     * component is handed — that one drives Blob and stops there. So the clock
     * is what this drives, and a version of this test that re-rendered with a
     * different `frame` would pass against a tree nailed to frame 0.
     */
    it('advances on the shared clock rather than on the frame prop', () => {
        const container = room({ scene: 'forest' });
        const tree = container.querySelector('.scene-foliage');

        expect(tree).not.toBeNull();

        tick(0);
        const held = tree?.getAttribute('viewBox');

        expect(held).not.toBeNull();

        // sway is 12 frames at 3fps: a third of a second to the next one.
        tick(400);

        expect(tree?.getAttribute('viewBox')).not.toBe(held);
    });

    /**
     * The clock derives its frame from the absolute timestamp so two Blobs
     * cannot drift apart, which means three tufts on one sheet and one
     * animation would move as one — the metronome this layer exists to avoid.
     */
    it('offsets tufts that share a sheet so they do not move as one', () => {
        const container = room({ scene: 'forest' });
        const drawn = [...container.querySelectorAll('.scene-foliage')];

        const tufts = SCENES.forest.foliage
            .map((layer, index) => ({ layer, node: drawn[index] }))
            .filter(({ layer }) => layer.animation === 'rustle');

        expect(tufts.length).toBeGreaterThan(1);
        expect(new Set(tufts.map(({ layer }) => layer.phase ?? 0)).size).toBe(
            tufts.length,
        );

        tick(0);

        const shown = new Set(
            tufts.map(({ node }) => node?.getAttribute('viewBox')),
        );

        expect(shown.size).toBe(tufts.length);
    });

    /**
     * The wash is the last child of the room, so anything drawn after it stays
     * bright at midnight. Blob is in front of the trees for the same reason
     * he is in front of the backdrop — he is standing in the clearing, not
     * behind it.
     *
     * The backdrop end matters at least as much and was the clause going
     * unchecked: it is an opaque 144×114 PNG over the whole room, so foliage
     * drawn before it is not dimmed or clipped, it is gone, and the screen
     * looks exactly like a scene that has no foliage at all.
     */
    it('draws over the backdrop, under Blob and under the light', () => {
        const container = room({ scene: 'forest' }, 23);
        const backdrop = container.querySelector('.scene-backdrop');
        const light = container.querySelector('.scene-light');
        const blob = container.querySelector('.blob-anim');
        const drawn = container.querySelectorAll('.scene-foliage');

        expect(backdrop).not.toBeNull();
        expect(light).not.toBeNull();
        expect(blob).not.toBeNull();
        expect(drawn.length).toBeGreaterThan(0);

        for (const node of drawn) {
            expect(
                node.compareDocumentPosition(backdrop as Node) &
                    Node.DOCUMENT_POSITION_PRECEDING,
            ).toBeTruthy();
            expect(
                node.compareDocumentPosition(blob as Node) &
                    Node.DOCUMENT_POSITION_FOLLOWING,
            ).toBeTruthy();
            expect(
                node.compareDocumentPosition(light as Node) &
                    Node.DOCUMENT_POSITION_FOLLOWING,
            ).toBeTruthy();
        }
    });

    /**
     * A sheet swaps whole frames, and easing between two of them is what makes
     * pixel art look wrong — the rule the sprite renderer already holds itself
     * to. Drawn with the sprite renderer because the SVG one eases its own
     * body on purpose, which would swamp the assertion.
     */
    it('applies no transition to anything in the scene', () => {
        const container = room({ scene: 'forest', renderer: 'sprite' }, 23);

        expect(
            container.querySelectorAll('.scene-foliage').length,
        ).toBeGreaterThan(0);

        for (const node of container.querySelectorAll('*')) {
            expect(node.getAttribute('style') ?? '').not.toContain(
                'transition',
            );
        }
    });

    /**
     * The whole reason the foliage reads an existing clock instead of starting
     * one. Four layers and a Blob share the frame budget one loop costs.
     */
    it('adds no second rAF loop, whatever is on screen', () => {
        renderHook(() => useSpriteClock('idle'));

        const container = room({ scene: 'forest' });

        expect(
            container.querySelectorAll('.scene-foliage').length,
        ).toBeGreaterThan(0);
        expect(pending).toHaveLength(1);

        tick(0);

        expect(pending).toHaveLength(1);
    });
});

describe('scene light', () => {
    it('washes the whole scene, Blob included, after dark', () => {
        const container = room({ scene: 'forest' }, 23);
        const light = container.querySelector('.scene-light') as SVGRectElement;
        const blob = container.querySelector('.blob-anim') as SVGElement;

        expect(light).not.toBeNull();
        // Drawn last, so it covers Blob rather than sitting behind it.
        expect(
            blob.compareDocumentPosition(light) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });

    /**
     * The fixture draws Blob with the SVG renderer; config ships `sprite`. The
     * reversal this light exists to make — the creature lit with the world
     * rather than exempt from it — is worth nothing if it is only ever checked
     * against the Blob the reader never sees.
     */
    it('washes Blob the sprite renderer draws, not only the SVG one', () => {
        const container = room({ scene: 'forest', renderer: 'sprite' }, 23);
        const light = container.querySelector('.scene-light') as SVGRectElement;
        const blob = container.querySelector('.blob-anim') as SVGElement;

        expect(container.querySelector('.blob-sprite')).not.toBeNull();
        expect(
            blob.compareDocumentPosition(light) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });

    it('washes the cabin too, so Blob is lit the same indoors', () => {
        const container = room(
            { scene: 'cabin', room_objects: ['bookshelf'] },
            23,
        );

        expect(container.querySelector('.scene-light')).not.toBeNull();
    });

    /**
     * Midday needs no help. An overlay at noon would tint Blob for nothing.
     */
    it('draws no light at midday', () => {
        expect(
            room({ scene: 'forest' }, 12).querySelector('.scene-light'),
        ).toBeNull();
    });

    it('uses a different light at each part of the day', () => {
        const fillAt = (hour: number) =>
            room({ scene: 'forest', room: FULL_DAY }, hour)
                .querySelector('.scene-light')
                ?.getAttribute('fill');

        expect(new Set([fillAt(6), fillAt(19), fillAt(23)]).size).toBe(3);
        // Distinctness alone cannot tell `light` from `wall` or `window`:
        // every field of the palette differs across parts, so the wash reads
        // as varying no matter which of them it was wired to.
        expect(fillAt(23)).toBe(FULL_DAY.night.light);
    });

    /**
     * Nothing else holds this value in place, and the failure is not a scene
     * a little too dim — at full strength a multiply leaves night unreadable.
     */
    it('dims by the amount the part of the day carries, not some other amount', () => {
        const opacityAt = (hour: number) =>
            room({ scene: 'forest', room: FULL_DAY }, hour)
                .querySelector('.scene-light')
                ?.getAttribute('opacity');

        expect(opacityAt(23)).toBe(String(FULL_DAY.night.dim));
        expect(opacityAt(6)).toBe(String(FULL_DAY.sunrise.dim));
    });

    /**
     * Order says the wash is on top of Blob; it says nothing about the wash
     * reaching him. A rect one pixel wide is still drawn last.
     */
    it('covers the whole room, not just the corner it starts in', () => {
        const container = room({ scene: 'forest' }, 23);
        const light = container.querySelector('.scene-light');

        // The room's viewBox, written out because `ROOM` is private to
        // companion-room.tsx — and the `blob-room` svg's own `viewBox` is what
        // these have to agree with, so that agreement is asserted here too
        // rather than left to drift.
        expect(light?.getAttribute('x')).toBe('-72');
        expect(light?.getAttribute('y')).toBe('-38');
        expect(light?.getAttribute('width')).toBe('144');
        expect(light?.getAttribute('height')).toBe('114');
        expect(
            container.querySelector('.blob-room')?.getAttribute('viewBox'),
        ).toBe('-72 -38 144 114');
    });
});

describe('room objects', () => {
    it('draws an object the record has earned', () => {
        expect(
            room({ room_objects: ['rug'] }).querySelector('.room-object--rug'),
        ).not.toBeNull();
    });

    it('skips an object it does not know rather than leaving a gap', () => {
        const container = room({ room_objects: ['spaceship'] });

        expect(container.querySelector('.room-object--spaceship')).toBeNull();
        // The room itself still renders.
        expect(container.querySelector('svg')).not.toBeNull();
    });

    it('draws every object the record has earned, at once', () => {
        const container = room(
            { room_objects: ['bookshelf', 'rug', 'lamp', 'plant', 'stool'] },
            12,
            { woodpile: 4 },
        );

        expect(
            container.querySelectorAll('[class*="room-object--"]'),
        ).toHaveLength(5);
        // The pile is bought, not earned — it lives outside the
        // `room-object` class namespace on purpose (see the comment on
        // `Woodpile` in companion-room.tsx) so a pile standing here does not
        // nudge the count above to 6. Asserted here rather than left to
        // "obviously wouldn't match": that selector once did match it.
        expect(container.querySelector('.room-woodpile')).not.toBeNull();
    });
});

describe('the woodpile', () => {
    it('draws nothing where the pile is until something is in it', () => {
        const container = room({}, 12, { inside: true, woodpile: 0 });

        expect(container.querySelector('[data-woodpile]')).toBeNull();
    });

    it('draws the pile once there is something in it', () => {
        const container = room({}, 12, { inside: true, woodpile: 4 });

        expect(container.querySelector('[data-woodpile]')).not.toBeNull();
    });

    /**
     * The no-digits rule belongs to the PICTURE, not just the bag button:
     * `companion-bag.test.tsx` already guards the bag's own `<form>` for
     * this, but that guard is scoped to the form and cannot see the room —
     * which is where the pile is actually drawn. Nothing outside this file
     * would redden if a digit were drawn into `Woodpile`'s own `<g>`.
     */
    it('never draws the amount as a number onto the pile itself', () => {
        const container = room({}, 12, { inside: true, woodpile: 4 });

        expect(
            container.querySelector('[data-woodpile]')?.textContent,
        ).not.toMatch(/\d/);
    });

    // scene: 'forest' on purpose, matching every other outdoor guard in this
    // file: the default fixture's scene is 'cabin', which
    // `indoors = inside || scene.name === 'cabin'` makes indoors
    // unconditionally, so `inside: false` alone would not reach the branch
    // this test means to guard.
    it('never draws the pile in the clearing, at any amount', () => {
        const container = room({ scene: 'forest' }, 12, {
            inside: false,
            woodpile: 400,
        });

        expect(container.querySelector('[data-woodpile]')).toBeNull();
    });

    /**
     * The picture is ASYMPTOTIC by necessity: the room is 114 units tall and
     * the pile is uncapped. Monotonic non-decreasing, and never reaching the
     * ceiling it approaches.
     */
    it('grows with the pile and never reaches its ceiling', () => {
        const heightAt = (amount: number): number =>
            Number(
                room({}, 12, { inside: true, woodpile: amount })
                    .querySelector('[data-woodpile]')
                    ?.getAttribute('data-woodpile-height'),
            );

        const amounts = [1, 3, 10, 50, 500, 100_000];
        const heights = amounts.map(heightAt);

        heights.forEach((h, i) => {
            if (i > 0) {
                expect(h).toBeGreaterThan(heights[i - 1]);
            }

            expect(h).toBeLessThan(WOODPILE_MAX_H);
        });
    });

    /**
     * The HEIGHT above is asymptotic and never plateaus — but the DRAWING
     * discretises it into rows of `ROW_H` (2.7 units) each, and a rounded
     * row count is not asymptotic: it saturates. Measured directly (not
     * derived): `rowCount = Math.ceil(h / ROW_H)` reaches its ceiling of 10
     * rows once `amount` crosses 171 — 171 draws 9 rows (29 logs), 172 draws
     * 10 (32 logs), and every amount from 172 upward draws the same 10 rows,
     * because `h` can approach but never reach `WOODPILE_MAX_H` (26), so
     * `h / ROW_H` can never clear 10. This is the plateau §8's asymptote
     * would become a cap if nothing pinned it — the number is 172, not a
     * round guess.
     */
    it('saturates the drawn stack at 172 logs, and never draws more however much piles up', () => {
        const drawnAt = (amount: number): string | undefined =>
            room({}, 12, { inside: true, woodpile: amount }).querySelector(
                '[data-woodpile]',
            )?.innerHTML;

        const atSaturation = drawnAt(172);

        expect(drawnAt(171)).not.toBe(atSaturation);
        expect(drawnAt(500)).toBe(atSaturation);
        expect(drawnAt(1_000_000)).toBe(atSaturation);
    });
});

describe('the shelter interior', () => {
    /**
     * Where Blob IS and what Blob has BUILT are independent facts. You can
     * stand outside a cabin or sit inside a lean-to, which is precisely what
     * the arc's own sentence about this phase conflated.
     */
    it('goes inside without the scene changing underneath it', () => {
        const markup = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'cabin',
        }).innerHTML;

        expect(markup).toContain('data-scene="forest"');
        expect(markup).toContain('data-interior="cabin"');
    });

    /** Each stage is a different interior, and only ever one of them. */
    it('draws the interior the stage that is standing has', () => {
        const leanTo = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'lean-to',
        }).innerHTML;
        const hut = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'hut',
        }).innerHTML;
        const cabin = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'cabin',
        }).innerHTML;

        expect(leanTo).toContain('data-interior="lean-to"');
        expect(hut).toContain('data-interior="hut"');
        expect(cabin).toContain('data-interior="cabin"');

        // A lean-to is open on one side, so it has no wall and no window; a
        // hut has walls and a gap that has been boarded over; only the cabin
        // has a window to look out of.
        expect(leanTo).not.toContain('data-window');
        expect(hut).toContain('data-window="shuttered"');
        expect(cabin).toContain('data-window="open"');

        // The other half of the same fact: `toContain` only ever checked for
        // the window each stage is supposed to have, so the cabin's window
        // drawn inside the hut (or the hut's inside the cabin) would have
        // passed every assertion above.
        expect(hut).not.toContain('data-window="open"');
        expect(cabin).not.toContain('data-window="shuttered"');
    });

    /** Outside, no interior is drawn at all — never two at once. */
    it('draws no interior while Blob is outside', () => {
        const markup = room({ scene: 'forest' }, 12, {
            shelter: 'cabin',
        }).innerHTML;

        expect(markup).not.toContain('data-interior');
        expect(markup).toContain('scene-backdrop');
    });

    /**
     * ITEM 4: nothing else in this file catches two stages being drawn at
     * once. The lean-to's own structure — its beam and its post — is gated on
     * `stage === 'lean-to'` alone; loosening that to `stage !== 'nothing'`
     * would draw it inside the hut and cabin too, and every case above would
     * stay green, because none of them looks for the lean-to's markup
     * anywhere but the lean-to.
     */
    it('draws the lean-to structure only in the lean-to, never in the hut or cabin', () => {
        const leanTo = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'lean-to',
        }).innerHTML;
        const hut = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'hut',
        }).innerHTML;
        const cabin = room({ scene: 'forest' }, 12, {
            inside: true,
            shelter: 'cabin',
        }).innerHTML;

        expect(leanTo).toContain('data-room-shelter="lean-to"');
        expect(hut).not.toContain('data-room-shelter="lean-to"');
        expect(cabin).not.toContain('data-room-shelter="lean-to"');
    });
});

describe('the shelter standing in the clearing', () => {
    // `scene: 'forest'` is required on every case here, matching every other
    // outdoor-branch test in this file: the default fixture's scene is
    // 'cabin', and `indoors = inside || scene.name === 'cabin'` makes that
    // scene indoors unconditionally, so a bare `room({}, ...)` never reaches
    // the branch `ShelterLayer` is drawn in.
    it('draws the stage that is standing', () => {
        const container = room({ scene: 'forest' }, 12, { shelter: 'hut' });
        const drawn = container.querySelector('[data-shelter]');

        expect(drawn).not.toBeNull();
        expect(drawn).toHaveAttribute('data-shelter', 'hut');
    });

    it('draws one stage and never two', () => {
        for (const stage of ['lean-to', 'hut', 'cabin']) {
            const container = room({ scene: 'forest' }, 12, { shelter: stage });

            expect(container.querySelectorAll('[data-shelter]')).toHaveLength(
                1,
            );
        }
    });

    it('draws nothing before anything is built', () => {
        const container = room({ scene: 'forest' }, 12, { shelter: null });

        expect(container.querySelector('[data-shelter]')).toBeNull();
    });

    it('draws nothing indoors, because you are looking at the inside of it', () => {
        const container = room({ scene: 'forest' }, 12, {
            shelter: 'cabin',
            inside: true,
        });

        expect(container.querySelector('[data-shelter]')).toBeNull();
    });

    it('stands the cell on the ground line, bottom-aligned on the base centre', () => {
        const container = room({ scene: 'forest' }, 12, { shelter: 'lean-to' });
        const drawn = container.querySelector('[data-shelter]');

        // shelter is [44, 34], CELL is 48; top-left is (x - CELL/2, y - CELL).
        expect(drawn).toHaveAttribute('x', '20');
        expect(drawn).toHaveAttribute('y', '-14');
        expect(drawn).toHaveAttribute('width', '48');
        expect(drawn).toHaveAttribute('height', '48');
    });
});

describe('the chest standing in the clearing', () => {
    // `scene: 'forest'` on every case here, matching every other outdoor
    // guard in this file: the default fixture's scene is 'cabin', which is
    // indoors unconditionally and never reaches the branch `ChestLayer` is
    // drawn in.
    it('draws no chest until one is standing', () => {
        const container = room({ scene: 'forest' }, 12, {
            chestStanding: false,
        });

        expect(container.querySelector('[data-chest]')).toBeNull();
    });

    it('draws the chest once one is standing', () => {
        const container = room({ scene: 'forest' }, 12, {
            chestStanding: true,
        });

        expect(container.querySelector('[data-chest]')).not.toBeNull();
        expect(container.querySelector('[data-chest]')).toHaveAttribute(
            'data-chest',
            'standing',
        );
    });

    it('draws one chest and never two', () => {
        const container = room({ scene: 'forest' }, 12, {
            chestStanding: true,
        });

        expect(container.querySelectorAll('[data-chest]')).toHaveLength(1);
    });

    /** Mirrors `ShelterLayer`'s own "draws nothing indoors" case. */
    it('draws nothing indoors, because you are looking at the inside of it', () => {
        const container = room({ scene: 'forest' }, 12, {
            chestStanding: true,
            inside: true,
            shelter: 'cabin',
        });

        expect(container.querySelector('[data-chest]')).toBeNull();
    });

    /**
     * The mutation that turns this red: drop the `- CHEST_CELL[1]` in
     * `ChestLayer` and draw from the point downward, which would plant the
     * chest below the ground it stands on — the same failure `ShelterLayer`
     * and `NodeLayer` both guard against.
     */
    it('hangs the chest cell above the base centre it stands on', () => {
        const container = room({ scene: 'forest' }, 12, {
            chestStanding: true,
        });
        const drawn = container.querySelector('[data-chest]');
        const [x, y] = SCENES.forest.chest!;

        expect(drawn).toHaveAttribute('x', String(x - CHEST_CELL[0] / 2));
        expect(drawn).toHaveAttribute('y', String(y - CHEST_CELL[1]));
        expect(drawn).toHaveAttribute('width', String(CHEST_CELL[0]));
        expect(drawn).toHaveAttribute('height', String(CHEST_CELL[1]));
    });

    /**
     * THE ONE SUBTLE PART. The chest's base y (73) sits between the heap's
     * (70) and the reeds' (76) — the only two nodes it overlaps in x — so it
     * has to paint after the heap and before the reeds, not after every node
     * regardless of depth.
     *
     * The mutation that turns this red: render `<ChestLayer>` after the
     * whole node loop instead of folding it into the sorted list — which
     * would put the chest on top of the reeds, the nearer thing, exactly
     * backwards from F3.6's rule.
     */
    it('draws the chest after the heap and before the reeds, not after everything', () => {
        const standing = SCENES.forest.nodes.map((spec) => ({
            node: spec.node,
            band: 'plenty',
        }));

        const container = room({ scene: 'forest' }, 12, {
            chestStanding: true,
            nodes: standing,
        });

        const heap = container.querySelector('[data-node="salvage"]');
        const chest = container.querySelector('[data-chest]');
        const reeds = container.querySelector('[data-node="reeds"]');

        expect(heap).not.toBeNull();
        expect(chest).not.toBeNull();
        expect(reeds).not.toBeNull();

        expect(
            heap!.compareDocumentPosition(chest!) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
        expect(
            chest!.compareDocumentPosition(reeds!) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });
});

describe('the nodes in the clearing', () => {
    const standing = (band: string) =>
        SCENES.forest.nodes.map((spec) => ({ node: spec.node, band }));

    /**
     * One sprite per node and exactly one. The "exactly one" half is the
     * clearing-side twin of the gap F3's final review found indoors, where
     * only the lean-to's interior was guarded and the hut's and the cabin's
     * could both draw with the whole suite green.
     *
     * The mutation that turns this red: render every band instead of the one
     * the payload names.
     */
    it('draws the band the payload names, and only that one', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={[{ node: 'reeds', band: 'plenty' }]}
            />,
        );

        const drawn = container.querySelectorAll('[data-node="reeds"]');

        expect(drawn).toHaveLength(1);
        expect(drawn[0]).toHaveAttribute('data-band', 'plenty');
    });

    /**
     * `data-band` above only echoes the prop straight back — it would read
     * correctly even if `NodeLayer` loaded the wrong file underneath it. This
     * pins the actual `href`, at a band other than `plenty`, so the two
     * cannot drift apart unnoticed.
     *
     * The mutation that turns this red: hardcode
     * `nodeSprite(node, 'plenty')` in `NodeLayer`, ignoring the band it was
     * passed. `toContain` rather than an exact match: Vite resolves the PNG
     * import to a hashed URL.
     */
    it('loads the file the band names, not just the attribute that echoes it', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={[{ node: 'reeds', band: 'bare' }]}
            />,
        );

        const href = container
            .querySelector('[data-node="reeds"]')
            ?.getAttribute('href');

        expect(href).toContain('node-reeds-bare');
        expect(href).not.toContain('node-reeds-plenty');
    });

    /**
     * A node the payload does not carry is not drawn. This is how the heap
     * disappears when it is drained: `HarvestNode` deletes the row, so
     * `CompanionBag::nodes()` stops sending it, even though `scenes.ts` still
     * knows where one would stand.
     */
    it('draws nothing for a node the payload does not carry', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={[]}
            />,
        );

        expect(container.querySelectorAll('[data-node]')).toHaveLength(0);
    });

    /**
     * Nothing grows indoors. "Where Blob is" and "what Blob has" are separate
     * facts, and F3 §1 exists to keep them apart.
     */
    it('draws no node indoors', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                inside
                nodes={standing('plenty')}
            />,
        );

        expect(container.querySelectorAll('[data-node]')).toHaveLength(0);
    });

    /**
     * `at` is the base centre now, so the cell hangs UP and LEFT of it — the
     * same contract `ShelterLayer` follows. Derived from `NODE_CELLS` rather
     * than pasted, so a deliberate coordinate change survives and only a wrong
     * derivation fails.
     *
     * The mutation that turns this red: drop the `- height` and draw from the
     * point downward, which would plant every node's art below the ground it
     * stands on.
     */
    it('hangs a node cell above the point it stands on', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={[{ node: 'reeds', band: 'bare' }]}
            />,
        );

        const spec = SCENES.forest.nodes.find((node) => node.node === 'reeds')!;
        const [width, height] = nodeCell('reeds')!;
        const art = container.querySelector('[data-node="reeds"]')!;

        expect(art.getAttribute('x')).toBe(String(spec.at[0] - width / 2));
        expect(art.getAttribute('y')).toBe(String(spec.at[1] - height));
    });

    /**
     * A band with no art draws nothing rather than throwing — a heap at zero
     * is the real case, and it can only arrive through a payload the server
     * does not send, so the guard is cheap insurance rather than a live path.
     */
    it('draws nothing for a band it has no art for', () => {
        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={[{ node: 'salvage', band: 'bare' }]}
            />,
        );

        expect(container.querySelectorAll('[data-node]')).toHaveLength(0);
    });

    /**
     * BLOB.md §11 trap 9: a shared fixture widened without anything asserting the
     * widening took does not fail a guard, it silently drops out of what the guard
     * covers. Three sections were added to this surface without one.
     *
     * Reads `bag()` rather than a hand-written list on purpose. A test that
     * supplies its own `nodes` array proves the COMPONENT can draw a heap and
     * proves nothing about whether any other test in the suite ever sees one —
     * and that second thing is what was actually missing.
     *
     * The mutation that turns this red: delete the `salvage` row from the fixture.
     */
    it('gives the whole suite a heap to reach', () => {
        const fixture = bag();
        const heap = fixture.nodes.find((node) => node.node === 'salvage');

        expect(heap).toBeDefined();

        const { container } = render(
            <CompanionRoom
                companion={companion({ scene: 'forest' })}
                animation="idle"
                frame={0}
                hour={12}
                nodes={fixture.nodes.map((node) =>
                    node.node === 'salvage'
                        ? { ...node, band: 'plenty' }
                        : node,
                )}
            />,
        );

        expect(
            container.querySelector('[data-node="salvage"]'),
        ).toHaveAttribute('data-band', 'plenty');
    });
});

describe('roomSize', () => {
    /**
     * The same arithmetic `roomOffset` does for a point, for a box. Both exist so
     * a real HTML button can be laid over a scaling `<svg>` and track it: a
     * percentage follows the picture at every width, and an absolute pixel size
     * would be right at exactly one.
     *
     * The mutation that turns this red: divide by ROOM.h in the width (the two
     * are 144 and 114, so a swap is not caught by a square case — which is why
     * the case below is deliberately NOT square).
     */
    it('sizes a box over the picture as a share of the room', () => {
        expect(roomSize(48, 114)).toEqual({
            width: '33.33333333333333%',
            height: '100%',
        });
        expect(roomSize(144, 57)).toEqual({ width: '100%', height: '50%' });
    });
});
