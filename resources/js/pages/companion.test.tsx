import type * as InertiaReact from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import { renderToString } from 'react-dom/server';
import { afterEach, describe, expect, it, vi } from 'vitest';

const page = { url: '/companion', props: { unread_notifications_count: 0 } };

/**
 * `router.post` is stubbed rather than exercised: touching a node is a visit,
 * and what the server does with it has its own feature test. What matters here
 * is that the press reaches the right URL at all.
 */
const post = vi.fn();

vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return {
        ...actual,
        Head: () => null,
        usePage: () => page,
        router: {
            ...actual.router,
            post: (...args: unknown[]) => post(...args),
        },
    };
});

import { roomOffset, roomSize } from '@/patyourself/companion-room';
import {
    bag,
    companion,
    noCompanion,
    unlock,
} from '@/patyourself/companion.fixture';
import { renderAtHome, renderClearing } from '@/patyourself/companion.harness';
import {
    nodeCell,
    SCENES,
    SHELTER_CELL,
    SHELTER_SPRITES,
} from '@/patyourself/scenes';

import CompanionPage from './companion';

// A few cases below pin the wall clock, which the place bar and the ambient
// both read. Restored here rather than in each one, so a failing assertion
// cannot leave `Date` faked for everything that follows it.
afterEach(() => {
    vi.useRealTimers();
    post.mockClear();
});

describe('Companion screen', () => {
    /**
     * Nothing yet is stated as a fact about the record, with nothing owed and
     * nothing to act on — and no empty room either, since there is nobody to
     * put in it.
     */
    it('says what brings Blob out, without asking for it', () => {
        render(<CompanionPage bag={bag()} companion={noCompanion()} />);

        expect(screen.getByText(/blob turns up once/i)).toBeInTheDocument();
        expect(screen.queryByText(/locked|to unlock|remaining/i)).toBeNull();
        expect(screen.queryByRole('button', { name: /pet/i })).toBeNull();
    });

    /** Renamed in the bag, and the page it is on still called it Blob. */
    it('heads the page with the name it was given', () => {
        const renamed = (
            <CompanionPage
                bag={bag()}
                companion={{ ...companion(), name: 'Pudding' }}
            />
        );

        // The page around the room, sent before the browser has a clock.
        expect(renderToString(renamed)).toContain('Pudding</h1>');

        render(renamed);

        expect(
            screen.getByRole('heading', { level: 1, name: 'Pudding' }),
        ).toBeInTheDocument();
    });

    it('heads the page with the name before there is anyone to draw', () => {
        render(
            <CompanionPage
                bag={bag()}
                companion={{ ...noCompanion(), name: 'Pudding' }}
            />,
        );

        expect(
            screen.getByRole('heading', { level: 1, name: 'Pudding' }),
        ).toBeInTheDocument();
    });

    it('lists what has happened, newest first, with the date each arrived', () => {
        render(
            <CompanionPage
                bag={bag()}
                companion={companion({
                    stage_index: 3,
                    log_count: 5,
                    features: ['blob', 'legs'],
                    items: [{ type: 'shoes', variant: null }],
                    unlocks: [
                        unlock(),
                        unlock({
                            name: 'legs',
                            message: 'Blob has legs now.',
                            unlocked_at: '2026-08-22T09:00:00+00:00',
                        }),
                        unlock({
                            kind: 'item',
                            name: 'shoes',
                            message: 'Blob has shoes now.',
                            unlocked_at: '2026-08-25T09:00:00+00:00',
                        }),
                    ],
                    latest_unlock: unlock({ kind: 'item', name: 'shoes' }),
                })}
            />,
        );

        const rows = screen.getAllByRole('listitem');

        expect(rows[0]).toHaveTextContent('shoes');
        expect(rows[0]).toHaveTextContent('25 Aug 2026');
        expect(rows[2]).toHaveTextContent('blob');
        expect(screen.getByText('Blob has shoes now.')).toBeInTheDocument();
    });

    /**
     * The acceptance criterion for this screen. History, not a trophy case: no
     * locked slot, no remaining count, no preview of what comes next, and
     * nothing anywhere that reads as a score.
     */
    it('never shows what has not happened', () => {
        renderClearing({
            bag: {
                // The clearing's shelter object renders only once something
                // has been built, on a scene that names it a place to
                // stand — the bare fixture and the default cabin scene both
                // leave it absent, which would leave this guard blind to it.
                shelter: { built: 'hut', label: 'hut', offer: null },
                // The fixture's own nodes all sit at `available: 0`, which is
                // real art (the `bare` band) but never the art this guard has
                // to cover — mapping over the fixture's rows, rather than
                // replacing the array, keeps the heap in place with nothing
                // standing at it (its `band: ''` has no sprite, so it stays
                // undrawn, which is the right clearing for an account that
                // never had a cabin) while giving the other three something
                // standing: reeds a `plenty`, the rest a `some`, so the guard
                // sees each drawn band at least once.
                nodes: bag().nodes.map((node) => {
                    if (node.node === 'salvage') {
                        return node;
                    }

                    return node.node === 'reeds'
                        ? {
                              ...node,
                              available: 27,
                              band: 'plenty',
                              known: true,
                          }
                        : { ...node, available: 3, band: 'some', known: true };
                }),
                // The at-home section renders only once a chest stands and only
                // with something in it. The bare fixture has neither, which
                // would leave this guard blind to the whole section rather than
                // failing on it — trap 9, which has bitten three times here.
                stash: {
                    standing: true,
                    items: [{ item: 'planks', label: 'planks', quantity: 7 }],
                },
            },
        });

        expect(
            screen.queryByText(
                /locked|next up|to unlock|remaining|streak|congratulation|\d+\s*%|\d+ of \d+/i,
            ),
        ).toBeNull();

        // The guard above walks the HOTSPOT loop, which a mutation to
        // `NodeSpot` (rendering `{available} of {total}` as visible text)
        // already reddens — but nothing here proves `CompanionRoom` ever
        // received `bag.nodes` at all. Deleting `nodes={bag.nodes}` from
        // `companion.tsx` leaves `CompanionRoom.nodes` at its `[]` default,
        // the clearing draws no node art, and every assertion above still
        // passes. Three of the four rows set up above resolve a sprite
        // (reeds `plenty`, deadfall and trunk `some`); the heap stays at
        // `band: ''`, which has none, so it never draws.
        expect(document.querySelectorAll('[data-node]')).toHaveLength(3);

        // The identical failure mode, one prop over: `chestStanding` carries
        // no fallback that happens to still draw something, the way
        // `nodes={[]}` at least renders an empty clearing. Deleting
        // `chestStanding={bag.stash.standing}` from `companion.tsx` leaves
        // `CompanionRoom.chestStanding` at its `false` default, the chest
        // this fixture stood at line 143 never draws, and nothing above
        // would notice.
        //
        // A third prop of this same class, `woodpile={bag.woodpile.amount}`,
        // cannot be guarded here — this fixture never stacks a pile, so its
        // default `0` draws nothing either way. See the assertion in
        // 'opens indoors at night once a pile stands' below, the one case
        // where a pile actually stands.
        expect(document.querySelectorAll('[data-chest]')).toHaveLength(1);
    });

    /**
     * The same guard, with the bag open.
     *
     * Two cases rather than one because the guard queries the rendered tree,
     * and a modal that only exists after a click would otherwise never be
     * inside it — the surface most at risk of showing a total would be the one
     * surface the acceptance criterion never looked at.
     */
    it('still shows nothing that has not happened once the bag is open', () => {
        renderClearing({
            bag: {
                xp: 48,
                held: 3,
                capacity: 5,
                items: [
                    {
                        item: 'fibre',
                        label: 'fibre',
                        category: 'material',
                        quantity: 3,
                        droppable: true,
                    },
                ],
                skills: [
                    {
                        skill: 'gather-fibre',
                        label: 'gather fibre',
                        price: 20,
                        known: false,
                        affordable: true,
                    },
                ],
                // The fixture's own nodes default to available: 0, which
                // leaves Clearing rendering null and this guard blind to it.
                // Mapping over the fixture's rows, rather than replacing the
                // array with one node, keeps the heap in place with nothing
                // standing at it (its `band: ''` has no sprite, so it stays
                // undrawn — the right clearing for an account that never had
                // a cabin) while giving the other three something standing:
                // reeds a `plenty`, the rest a `some`, so the guard sees each
                // drawn band at least once. Replacing the array here rather
                // than mapping is trap 9 committed while fixing trap 9 — it
                // silently drops the other three out of this very guard.
                nodes: bag().nodes.map((node) => {
                    if (node.node === 'salvage') {
                        return node;
                    }

                    return node.node === 'reeds'
                        ? {
                              ...node,
                              available: 27,
                              band: 'plenty',
                              known: true,
                          }
                        : { ...node, available: 3, band: 'some', known: true };
                }),
                // The fixture's own shelter defaults to a null offer, which
                // leaves the bag's own Shelter section rendering null and
                // this guard blind to it — a section that renders null is
                // a section the acceptance criterion is not checking. A
                // non-null offer so that row actually renders inside this
                // assertion.
                //
                // `built` and `label` are non-null for the same reason:
                // the clearing's own shelter object (the room hotspot,
                // not this bag row) renders only once something has been
                // built, so this guard has to build something or it is
                // asserting over a scene the object is absent from.
                shelter: {
                    built: 'hut',
                    label: 'hut',
                    offer: {
                        stage: 'lean-to',
                        label: 'lean-to',
                        recipe: { planks: 4 },
                        buildable: false,
                    },
                },
                // The at-home section renders only once a chest stands and only
                // with something in it. The bare fixture has neither, which
                // would leave this guard blind to the whole section rather than
                // failing on it — trap 9, which has bitten three times here.
                stash: {
                    standing: true,
                    items: [{ item: 'planks', label: 'planks', quantity: 7 }],
                },
            },
        });

        fireEvent.click(screen.getByRole('button', { name: /bag/i }));

        expect(screen.getByRole('dialog')).toBeInTheDocument();

        // Proof the section is actually in what follows. Widening the fixture
        // is not proof it rendered; an unnamed section drops silently out of
        // this guard's coverage instead of failing it.
        expect(screen.getByText('At home')).toBeInTheDocument();
        expect(
            screen.queryByText(
                /locked|next up|to unlock|remaining|streak|congratulation|\d+\s*%|\d+ of \d+/i,
            ),
        ).toBeNull();

        // Same gap as the guard above, checked with the bag open: deleting
        // `nodes={bag.nodes}` from `companion.tsx` leaves the clearing behind
        // the dialog drawing no node art at all, and nothing above would
        // notice. Three of the four rows set up above resolve a sprite
        // (reeds `plenty`, deadfall and trunk `some`); the heap stays at
        // `band: ''`, which has none, so it never draws.
        expect(document.querySelectorAll('[data-node]')).toHaveLength(3);

        // The same gap, one prop over: the room stays mounted behind the
        // dialog, so a dropped `chestStanding={bag.stash.standing}` would
        // leave the chest this fixture stood at line 260 undrawn here too.
        expect(document.querySelectorAll('[data-chest]')).toHaveLength(1);
    });

    it('relays what Blob has to say, near Blob', () => {
        render(
            <CompanionPage
                bag={bag()}
                companion={companion()}
                remark="Blob has been standing by the window a lot this week."
            />,
        );

        expect(
            screen.getByText(/standing by the window a lot this week/i),
        ).toBeInTheDocument();
    });

    /**
     * Silence, not a placeholder and not a default line. Nothing on the screen
     * should suggest a remark is missing.
     */
    it('says nothing when there is nothing to say', () => {
        render(
            <CompanionPage bag={bag()} companion={companion()} remark={null} />,
        );

        expect(screen.queryByTestId('companion-remark')).toBeNull();
        expect(screen.queryByText(/nothing to say|no remarks/i)).toBeNull();
    });

    it('names a recoloured item by its variant', () => {
        render(
            <CompanionPage
                bag={bag()}
                companion={companion({
                    items: [{ type: 'scarf', variant: 'coral' }],
                    unlocks: [
                        unlock({
                            kind: 'item',
                            name: 'scarf',
                            variant: 'coral',
                            message: 'Blob has another scarf, in coral.',
                        }),
                    ],
                })}
            />,
        );

        expect(screen.getByText('scarf (coral)')).toBeInTheDocument();
    });

    /**
     * Where Blob is and when — two facts the drawing already carried and the
     * screen never said out loud. Both come off the same hour the room lights
     * itself by, which is the point: a bar reading "day" over a night-lit
     * forest would be two clocks, and two clocks is how the light starts
     * looking broken rather than deliberate.
     */
    describe('the place bar', () => {
        it('names where Blob is and what part of the day it is', () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date('2026-09-11T19:30:00'));

            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(screen.getByText('the forest')).toBeInTheDocument();
            expect(screen.getByText('dusk · 19:30')).toBeInTheDocument();
        });

        it('reads the same hour the room and the ambient do', () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date('2026-09-11T22:00:00'));

            const { container } = render(
                <CompanionPage bag={bag()} companion={companion()} />,
            );

            expect(screen.getByText('night · 22:00')).toBeInTheDocument();
            expect(
                container
                    .querySelector('.blob-room')
                    ?.getAttribute('data-part-of-day'),
            ).toBe('night');
            expect(
                container
                    .querySelector('.blob-anim')
                    ?.getAttribute('data-animation'),
            ).toBe('sleep');
        });
    });

    /**
     * The page is rendered twice, by the server and then by the browser, and
     * the two never read the same clock. Noon on one and ten at night on the
     * other is the worst case; a minute turning over between them is the
     * everyday one.
     *
     * Opening indoors is asserted because it is decided once, on the first
     * render: read the server's clock there and the page is wrong all night.
     */
    it('takes over from the server without a mismatch, on the browser’s clock', () => {
        const screenAtNight = (
            <CompanionPage
                bag={bag({
                    woodpile: {
                        amount: 6,
                        takes: ['deadfall', 'timber', 'planks'],
                    },
                    shelter: { built: 'cabin', label: 'cabin', offer: null },
                })}
                companion={companion()}
            />
        );
        const mismatch = vi.fn();
        const container = document.createElement('div');
        document.body.append(container);
        vi.useFakeTimers({ toFake: ['Date'] });

        vi.setSystemTime(new Date('2026-09-23T12:00:00'));
        container.innerHTML = renderToString(screenAtNight);

        vi.setSystemTime(new Date('2026-09-23T22:00:00'));
        render(screenAtNight, {
            container,
            hydrate: true,
            onRecoverableError: mismatch,
        });

        expect(mismatch).not.toHaveBeenCalled();
        expect(screen.getByText('night · 22:00')).toBeInTheDocument();
        expect(screen.getByText('the cabin')).toBeInTheDocument();
    });

    /**
     * Where Blob spends the night, once a pile stands. WHETHER Blob sleeps
     * stays the clock alone — these are all about WHERE, which is what was
     * built.
     */
    describe('the pile and where Blob sleeps', () => {
        it('opens indoors at night once a pile stands', () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date('2026-09-23T22:00:00'));

            renderAtHome({
                bag: {
                    woodpile: {
                        amount: 6,
                        takes: ['deadfall', 'timber', 'planks'],
                    },
                    shelter: { built: 'cabin', label: 'cabin', offer: null },
                },
            });

            expect(screen.getByRole('img')).toBeInTheDocument();

            // The same failure mode as the two props guarded above (see the
            // comment on `chestStanding` in the 'never shows what has not
            // happened' test), a third time over: `CompanionRoom.woodpile`
            // defaults to `0`, which draws no pile at all. Deleting
            // `woodpile={bag.woodpile.amount}` from `companion.tsx` would
            // leave the fixture's `amount: 6` above stranded — never reaching
            // `CompanionRoom` — and nothing above this line would notice.
            expect(document.querySelectorAll('[data-woodpile]')).toHaveLength(
                1,
            );
        });

        it('stays outside at night when nothing is stacked', () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date('2026-09-23T22:00:00'));

            renderClearing({
                bag: {
                    shelter: { built: 'cabin', label: 'cabin', offer: null },
                },
            });

            expect(screen.getByRole('img')).toBeInTheDocument();
        });

        it('stays outside in daylight however much is stacked', () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date('2026-09-23T12:00:00'));

            renderClearing({
                bag: {
                    woodpile: {
                        amount: 400,
                        takes: ['deadfall', 'timber', 'planks'],
                    },
                    shelter: { built: 'cabin', label: 'cabin', offer: null },
                },
            });

            expect(screen.getByRole('img')).toBeInTheDocument();
        });
    });

    /**
     * XP and the bag: the balance stated, and the bag behind a button rather
     * than on the page. Nothing here is a target — the moment a number grows a
     * ceiling, the checklist is back in through the window.
     */
    describe('the balance and the bag', () => {
        it('shows the balance, and nothing to reach', () => {
            render(
                <CompanionPage bag={bag({ xp: 48 })} companion={companion()} />,
            );

            expect(screen.getByText('48 xp')).toBeInTheDocument();
            expect(
                screen.queryByText(/next at|target|of \d+ xp|\d+ xp to/i),
            ).toBeNull();
        });

        /** The bag's one ambient fact, on the thing that opens it. */
        it('carries the capacity on the button', () => {
            render(
                <CompanionPage
                    bag={bag({ held: 3, capacity: 10 })}
                    companion={companion()}
                />,
            );

            expect(
                screen.getByRole('button', { name: /bag/i }),
            ).toHaveTextContent('3 / 10');
        });

        /** Closed until asked for. Nothing opens on arrival. */
        it('keeps the bag shut until the button is pressed', () => {
            render(<CompanionPage bag={bag()} companion={companion()} />);

            expect(screen.queryByRole('dialog')).toBeNull();

            fireEvent.click(screen.getByRole('button', { name: /bag/i }));

            expect(screen.getByRole('dialog')).toBeInTheDocument();
        });

        /** And it closes again without taking the page with it. */
        it('closes again on the dialog’s own control', () => {
            render(<CompanionPage bag={bag()} companion={companion()} />);

            fireEvent.click(screen.getByRole('button', { name: /bag/i }));
            fireEvent.click(
                screen.getByRole('button', { name: /close the bag/i }),
            );

            expect(screen.queryByRole('dialog')).toBeNull();
            expect(
                screen.getByRole('button', { name: /pet/i }),
            ).toBeInTheDocument();
        });

        /** Adding a button never takes one away. */
        it('keeps the other plinth buttons alongside it', () => {
            render(<CompanionPage bag={bag()} companion={companion()} />);

            for (const name of [/pet/i, /play/i, /poke/i, /bag/i]) {
                expect(screen.getByRole('button', { name })).toBeEnabled();
            }
        });

        /**
         * Before Blob exists there is no room, no plinth and nothing gathered,
         * so there is no bag either — the same rule the buttons already follow.
         */
        it('offers no bag before Blob exists', () => {
            render(<CompanionPage bag={bag()} companion={noCompanion()} />);

            expect(screen.queryByRole('button', { name: /bag/i })).toBeNull();
        });
    });

    /**
     * The clearing. Both things are standing in it from the first visit, and a
     * node Blob cannot use looks exactly like one it can — that sameness IS the
     * mechanic, so it is what these cases pin.
     */
    describe('the clearing', () => {
        it('draws everything in the clearing, met or not', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(
                screen.getByRole('button', { name: /the reeds/i }),
            ).toBeInTheDocument();
            expect(
                screen.getByRole('button', { name: /the fallen branches/i }),
            ).toBeInTheDocument();
        });

        /**
         * No lock, no dimming, no price. The price lives in the bag, which the
         * first encounter opens — a node you cannot use has to look like one
         * you can, or the invitation to click it disappears.
         */
        it('shows no lock and no price on a node it cannot use', () => {
            const { container } = render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            const reeds = screen.getByRole('button', { name: /the reeds/i });

            expect(reeds).toBeEnabled();
            expect(reeds).not.toHaveClass('is-known');
            expect(container.textContent ?? '').not.toMatch(
                /locked|requires|need the|learn first/i,
            );
        });

        it('touches the node it names', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            fireEvent.click(screen.getByRole('button', { name: /the reeds/i }));

            expect(post).toHaveBeenCalledTimes(1);
            expect(post.mock.calls[0][0]).toContain('/companion/nodes/reeds');
        });

        /**
         * What is standing there, once something is. The art carries the
         * picture now, so the count lives only in the accessible name —
         * `NodeSpot` carries no text content at all.
         *
         * The mutation that turns this red: drop the `available > 0` guard
         * so a zero prints a count of what has not accrued — the fallen
         * branches' name would then be "the fallen branches, 0" and the
         * exact-name lookup below would stop finding it.
         */
        it('shows what has accrued, and nothing when nothing has', () => {
            render(
                <CompanionPage
                    companion={companion({ scene: 'forest' })}
                    bag={bag({
                        nodes: [
                            {
                                node: 'reeds',
                                label: 'the reeds',
                                available: 4,
                                band: 'some',
                                skill: 'gather-fibre',
                                met: true,
                                known: true,
                                usable: true,
                            },
                            {
                                node: 'deadfall',
                                label: 'the fallen branches',
                                available: 0,
                                band: 'bare',
                                skill: 'gather-wood',
                                met: false,
                                known: false,
                                usable: false,
                            },
                        ],
                    })}
                />,
            );

            expect(
                screen.getByRole('button', { name: 'the reeds, 4' }),
            ).toBeInTheDocument();
            // A zero would be a count of what you have not got.
            expect(
                screen.getByRole('button', { name: 'the fallen branches' }),
            ).toBeInTheDocument();
        });

        /** Indoors there is no clearing, so there is nothing to touch. */
        it('draws no clearing in the cabin', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'cabin' })}
                />,
            );

            expect(
                screen.queryByRole('button', { name: /the reeds/i }),
            ).toBeNull();
        });

        /** What just happened, in the same bubble Blob's remarks use. */
        it('says what the last press did, over the coach’s line', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                    remark="Blob has been standing by the window."
                    said="Blob turns the reeds over and puts them down again."
                />,
            );

            expect(
                screen.getByText(/turns the reeds over/i),
            ).toBeInTheDocument();
            expect(screen.queryByText(/standing by the window/i)).toBeNull();
        });

        /** A revealed skill opens the bag, once, without being asked. */
        it('opens the bag when an encounter revealed something', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                    said="Blob turns the reeds over and puts them down again."
                    revealed
                />,
            );

            expect(screen.getByRole('dialog')).toBeInTheDocument();
            // And says it there, because the bubble is behind the overlay.
            expect(
                screen.getByText(/turns the reeds over/i),
            ).toBeInTheDocument();
        });

        it('opens nothing when the encounter revealed nothing', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                    said="Blob checks the reeds. Nothing has grown back yet."
                />,
            );

            expect(screen.queryByRole('dialog')).toBeNull();
        });

        /**
         * Three things stand in the clearing, all of them from the start. A node
         * you cannot use looks exactly like one you can — that is the whole
         * discovery mechanic, and a lock would undo it.
         */
        it('stands the trunk in the clearing beside the other two', () => {
            render(
                <CompanionPage
                    companion={companion({ scene: 'forest' })}
                    bag={bag({
                        nodes: [
                            {
                                node: 'deadfall',
                                label: 'the fallen branches',
                                available: 0,
                                band: 'bare',
                                skill: 'gather-wood',
                                met: false,
                                known: false,
                                usable: false,
                            },
                            {
                                node: 'reeds',
                                label: 'the reeds',
                                available: 0,
                                band: 'bare',
                                skill: 'gather-fibre',
                                met: false,
                                known: false,
                                usable: false,
                            },
                            {
                                node: 'trunk',
                                label: 'the fallen trunk',
                                available: 0,
                                band: 'bare',
                                skill: 'chop-wood',
                                met: false,
                                known: false,
                                usable: false,
                            },
                        ],
                    })}
                />,
            );

            expect(
                screen.getByRole('button', { name: 'the fallen trunk' }),
            ).toBeEnabled();
        });

        /** What is standing there is clickable, and going inside is what it does. */
        it('stands the shelter in the clearing and lets Blob go into it', () => {
            render(
                <CompanionPage
                    bag={bag({
                        shelter: {
                            built: 'cabin',
                            label: 'cabin',
                            offer: null,
                        },
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            const shelter = screen.getByRole('button', {
                name: /go inside the cabin/i,
            });

            expect(shelter).toHaveClass('c-shelter');

            fireEvent.click(shelter);

            expect(screen.getByRole('img')).toHaveAttribute(
                'data-interior',
                'cabin',
            );
        });

        /**
         * The picture already says what is standing there — the label lives
         * on the art now, not on the button. The button's only job is to
         * name what pressing it does.
         */
        it('names the way into what Blob built, without printing a word on the picture', () => {
            render(
                <CompanionPage
                    bag={bag({
                        shelter: { built: 'hut', label: 'hut', offer: null },
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            const control = screen.getByRole('button', {
                name: /go inside the hut/i,
            });

            expect(control).toBeEnabled();
            // The art says what it is. The control must not also say it.
            // `toBeEmptyDOMElement()`, not `toHaveTextContent('')`: jest-dom
            // prints a warning on the latter's failure that reads as an
            // invitation to delete the assertion rather than fix it.
            expect(control).toBeEmptyDOMElement();
        });

        /**
         * `NodeSpot` still has no art to sit over — the label is still its
         * text content. What this pins is the explicit name, so the accessible
         * name survives the day F3.6 puts a sprite where the text is now.
         *
         * A stocked node, not the bare fixture: every node there defaults to
         * `available: 0`, and an explicit `aria-label` overrides the subtree
         * entirely — so a bare-fixture render cannot see the count drop out
         * of the accessible name the way it would for a sighted user reading
         * the visible `<i>4</i>`.
         */
        it('still names each thing in the clearing for a screen reader, count included', () => {
            render(
                <CompanionPage
                    bag={bag({
                        nodes: [
                            {
                                node: 'reeds',
                                label: 'the reeds',
                                available: 4,
                                band: 'some',
                                skill: 'gather-fibre',
                                met: true,
                                known: true,
                                usable: true,
                            },
                        ],
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(
                screen.getByRole('button', { name: /the reeds/i }),
            ).toHaveAttribute('aria-label', 'the reeds, 4');
        });

        /** Nothing built, nothing standing. Not an outline, not a footprint. */
        it('stands nothing in the clearing before anything is built', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(document.querySelector('.c-shelter')).toBeNull();
        });

        /**
         * `CompanionBag::shelter()` deliberately keeps forwarding a stage
         * config no longer defines — nothing about Blob is ever taken
         * because an author edited a list. `ShelterLayer` already handles
         * that (`shelterSprite` returns `undefined` and it draws nothing);
         * `ShelterSpot` used to be gated only on `bag.shelter.built !==
         * null`, which left an invisible, unlabelled 174×174 button
         * standing over the clearing — worse than the retired stage it
         * covered, because it swallowed clicks meant for whatever else was
         * under it.
         */
        it('stands no shelter control over a stage the sprite sheet no longer knows', () => {
            const retiredStage = 'yurt';
            // Guards the test itself: if a future stage were ever named
            // `yurt`, this case would stop exercising the retired-stage path
            // and ought to fail here rather than pass for the wrong reason.
            expect(Object.hasOwn(SHELTER_SPRITES, retiredStage)).toBe(false);

            render(
                <CompanionPage
                    bag={bag({
                        shelter: {
                            built: retiredStage,
                            label: retiredStage,
                            offer: null,
                        },
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(document.querySelector('[data-shelter]')).toBeNull();
            expect(document.querySelector('.c-shelter')).toBeNull();
        });

        /**
         * The control sits on the art's own centre, not the base centre
         * `SCENES.forest.shelter` names — `.c-node` is translated by
         * -50%,-50%, and the art hangs above the point the structure stands
         * on rather than around it. Derived from `SCENES.forest.shelter` and
         * `SHELTER_CELL` rather than pasted, so this only fails on a wrong
         * derivation and survives a deliberate coordinate change.
         *
         * A mutated offset here is not a cosmetic miss: shifting the box
         * down by `SHELTER_CELL` moves it over the reeds' and the heap's own
         * labels and, being last in DOM order among `.c-node` siblings at the
         * same z-index, paints over their hit targets.
         */
        it('positions the shelter control on the art, not on the base it stands on', () => {
            render(
                <CompanionPage
                    bag={bag({
                        shelter: {
                            built: 'cabin',
                            label: 'cabin',
                            offer: null,
                        },
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            const [shelterX, shelterY] = SCENES.forest.shelter!;
            const expected = roomOffset(shelterX, shelterY - SHELTER_CELL / 2);

            const control = screen.getByRole('button', {
                name: /go inside the cabin/i,
            });

            expect(control.style.left).toBe(expected.left);
            expect(control.style.top).toBe(expected.top);
        });

        /**
         * `toHaveClass`, not `toContain` on the class string: a template literal that
         * eats its leading space ships `class="c-nodec-node--art"`, and a substring
         * check passes on exactly that.
         *
         * The mutation that turns this red: drop `roomSize(...)` from the style.
         */
        it('sizes the shelter control to its art', () => {
            renderClearing({
                bag: { shelter: { built: 'hut', label: 'hut', offer: null } },
            });

            const spot = screen.getByRole('button', {
                name: /go inside the hut/i,
            });

            expect(spot).toHaveClass('c-node', 'c-shelter', 'c-node--art');
            expect(spot.style.width).not.toBe('');
            expect(spot.style.height).not.toBe('');
        });

        /**
         * The heap is a hotspot like any other, and it is there only because the
         * payload says it is — the page draws a spec only where the server sent a
         * node to match it.
         */
        it('stands the heap in the clearing only when there is one', () => {
            const withoutHeap = render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(
                screen.queryByRole('button', { name: /the heap/i }),
            ).toBeNull();

            withoutHeap.unmount();

            render(
                <CompanionPage
                    bag={bag({
                        nodes: [
                            {
                                node: 'salvage',
                                label: 'the heap',
                                available: 26,
                                band: 'plenty',
                                skill: null,
                                met: true,
                                known: true,
                                usable: true,
                            },
                        ],
                    })}
                    companion={companion({ scene: 'forest' })}
                />,
            );

            expect(
                screen.getByRole('button', { name: /the heap/i }),
            ).toBeInTheDocument();
        });

        describe('the chest', () => {
            /**
             * Absent entirely until one is built, the same rule `ShelterSpot`
             * follows: a chest nobody built is not an invisible hit region.
             */
            it('offers no chest control until one is standing', () => {
                renderClearing({
                    bag: { stash: { standing: false, items: [] } },
                });

                expect(
                    screen.queryByRole('button', { name: /chest/i }),
                ).not.toBeInTheDocument();
            });

            /**
             * Clicking it opens the bag rather than posting anything — the
             * same shape `@/routes/companion/stash` is deliberately NOT used
             * here for, per the task's own interface note: deciding how much
             * to move is a bag question, and the clearing is where a thing
             * IS.
             */
            it('opens the bag from the chest once one is standing', () => {
                renderClearing({
                    bag: { stash: { standing: true, items: [] } },
                });

                expect(post).not.toHaveBeenCalled();

                fireEvent.click(screen.getByRole('button', { name: /chest/i }));

                expect(post).not.toHaveBeenCalled();
                expect(screen.getByRole('dialog')).toBeInTheDocument();
                expect(screen.getByText('At home')).toBeInTheDocument();
            });

            it('sizes the chest control to its art', () => {
                renderClearing({
                    bag: { stash: { standing: true, items: [] } },
                });

                const spot = screen.getByRole('button', {
                    name: /open the chest/i,
                });

                expect(spot).toHaveClass('c-node', 'c-chest', 'c-node--art');
                expect(spot.style.width).not.toBe('');
                expect(spot.style.height).not.toBe('');
            });

            /**
             * THE SECOND ORDERING. `companion-room.tsx`'s SVG layer draws off
             * `paintOrder`, sorted by base y — trunk 42, heap 70, chest 73,
             * branches 74, reeds 76 — so the reeds paint over the chest
             * where their cells overlap (x 20..47, y 40..73: about 79% of
             * the chest's own box). Every hotspot button shares one
             * `z-index` (`.c-node` in `patyourself.css`), so hit-testing
             * favours whichever is LATER in the DOM — if that ordering ever
             * disagreed with the art's, a click in the overlap would open
             * the chest while the player is looking at reeds.
             *
             * jsdom has no layout engine, so this asserts DOM order only —
             * never which button "receives" a click, and never geometry.
             *
             * The mutation that turns this red: move `ChestSpot` back to
             * being appended after the sorted node/shelter sequence instead
             * of folded into the one `paintOrder` call — which is exactly
             * where the brief's own sample code first placed it.
             */
            it('orders every hotspot by base y, the same order the art paints in', () => {
                renderClearing({
                    bag: {
                        nodes: bag().nodes.map((node) => ({
                            ...node,
                            available: 3,
                            band: 'plenty',
                            known: true,
                        })),
                        shelter: { built: 'hut', label: 'hut', offer: null },
                        stash: { standing: true, items: [] },
                    },
                });

                // Base y, ascending: shelter 34, trunk 42, heap 70, chest 73,
                // branches 74, reeds 76.
                const shelter = screen.getByRole('button', {
                    name: /go inside the hut/i,
                });
                const trunk = screen.getByRole('button', {
                    name: /the fallen trunk/i,
                });
                const heap = screen.getByRole('button', {
                    name: /the heap/i,
                });
                const chest = screen.getByRole('button', {
                    name: /open the chest/i,
                });
                const branches = screen.getByRole('button', {
                    name: /the fallen branches/i,
                });
                const reeds = screen.getByRole('button', {
                    name: /the reeds/i,
                });

                const isBefore = (earlier: Element, later: Element) =>
                    Boolean(
                        earlier.compareDocumentPosition(later) &
                        Node.DOCUMENT_POSITION_FOLLOWING,
                    );

                expect(isBefore(shelter, trunk)).toBe(true);
                expect(isBefore(trunk, heap)).toBe(true);
                expect(isBefore(heap, chest)).toBe(true);
                expect(isBefore(chest, branches)).toBe(true);
                expect(isBefore(branches, reeds)).toBe(true);
            });
        });
    });

    describe('what Blob has to say', () => {
        /** Blob talking, over the scene — not the app captioning the picture. */
        it('puts it on the scene, and lets it be put away', () => {
            const { container } = render(
                <CompanionPage
                    bag={bag()}
                    companion={companion()}
                    remark="Blob watched the grass move for a while."
                />,
            );

            expect(container.querySelector('.c-stage .c-said')).not.toBeNull();

            fireEvent.click(screen.getByRole('button', { name: /dismiss/i }));

            expect(screen.queryByTestId('companion-remark')).toBeNull();
        });

        /**
         * The one case the bubble cannot cover: before Blob exists there is no
         * scene to hang it on, and the line still has to be relayed. The
         * server decides whether there is one, not this screen — see the note
         * on `nothingYet` in the page.
         */
        it('still relays it before Blob exists, as plain type', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={noCompanion()}
                    remark="Blob is nearly here."
                />,
            );

            expect(screen.getByTestId('companion-remark')).toBeInTheDocument();
            expect(
                screen.queryByRole('button', { name: /dismiss/i }),
            ).toBeNull();
        });
    });

    describe('poking Blob', () => {
        it('reacts when the scene itself is touched', () => {
            const { container } = render(
                <CompanionPage bag={bag()} companion={companion()} />,
            );

            fireEvent.click(container.querySelector('.blob-room') as Element);

            expect(
                container
                    .querySelector('.blob-anim')
                    ?.getAttribute('data-animation'),
            ).toBe('notice');
        });

        /** The same reaction on a real button, so it is reachable by keyboard. */
        it('offers the same thing as a button', () => {
            const { container } = render(
                <CompanionPage bag={bag()} companion={companion()} />,
            );

            fireEvent.click(screen.getByRole('button', { name: /poke/i }));

            expect(
                container
                    .querySelector('.blob-anim')
                    ?.getAttribute('data-animation'),
            ).toBe('notice');
        });
    });

    describe('the record', () => {
        it('says when it began, and marks only the newest arrival', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({
                        features: ['blob', 'legs'],
                        unlocks: [
                            unlock({
                                unlocked_at: '2026-08-20T09:00:00+00:00',
                            }),
                            unlock({
                                name: 'legs',
                                message: 'Blob has legs now.',
                                unlocked_at: '2026-08-27T09:00:00+00:00',
                            }),
                        ],
                    })}
                />,
            );

            expect(screen.getByText('since 20 Aug 2026')).toBeInTheDocument();
            expect(screen.getAllByText('newest')).toHaveLength(1);
            expect(screen.getAllByRole('listitem')[0]).toHaveTextContent(
                'legs',
            );

            // `toHaveClass`, which splits on whitespace, and never
            // `toContain` — the failure this guards is a marker class
            // concatenated onto the layout class with no space between
            // them, and a substring check passes on exactly that.
            const [newest, older] = screen.getAllByRole('listitem');

            expect(newest).toHaveClass('c-entry', 'is-new');
            expect(older).toHaveClass('c-entry');
            expect(older).not.toHaveClass('is-new');
        });

        it('marks each line with the kind of thing that arrived', () => {
            const { container } = render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({
                        items: [{ type: 'shoes', variant: null }],
                        abilities: ['wave'],
                        unlocks: [
                            unlock(),
                            unlock({
                                kind: 'ability',
                                name: 'wave',
                                message: 'Blob can wave.',
                            }),
                            unlock({
                                kind: 'item',
                                name: 'shoes',
                                message: 'Blob has shoes now.',
                            }),
                        ],
                    })}
                />,
            );

            const kinds = [
                ...container.querySelectorAll('.c-log .companion-glyph'),
            ].map((glyph) => glyph.getAttribute('data-glyph'));

            expect(kinds).toEqual(['item', 'ability', 'body']);
        });

        /** No dangling "since" when the record carries no date to name. */
        it('says nothing about when it began if nothing is dated', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({
                        unlocks: [unlock({ unlocked_at: null })],
                        latest_unlock: unlock({ unlocked_at: null }),
                    })}
                />,
            );

            expect(screen.queryByText(/^since/i)).toBeNull();
        });
    });

    describe('pet and play', () => {
        /**
         * Always enabled. No cooldown, no daily limit, no counter and no meter
         * — pressing them is not progress and Blob never asks to be pressed.
         */
        it('offers both, with nothing gating them', () => {
            render(<CompanionPage bag={bag()} companion={companion()} />);

            const pet = screen.getByRole('button', { name: /pet/i });
            const play = screen.getByRole('button', { name: /play/i });

            expect(pet).toBeEnabled();
            expect(play).toBeEnabled();

            fireEvent.click(pet);
            fireEvent.click(pet);
            fireEvent.click(play);

            expect(pet).toBeEnabled();
            expect(play).toBeEnabled();
        });

        it('plays the reaction on the drawing', () => {
            const { container } = render(
                <CompanionPage bag={bag()} companion={companion()} />,
            );

            fireEvent.click(screen.getByRole('button', { name: /pet/i }));

            expect(
                container
                    .querySelector('.blob-anim')
                    ?.getAttribute('data-animation'),
            ).toBe('pet');
        });

        /** Nothing about a press is recorded, so nothing about it is shown. */
        it('shows no tally and no cooldown', () => {
            const { container } = render(
                <CompanionPage bag={bag()} companion={companion()} />,
            );

            fireEvent.click(screen.getByRole('button', { name: /pet/i }));

            expect(container.textContent ?? '').not.toMatch(
                /again in|\d+\s*(left|remaining|times|more)|cooldown|lonely|hungry|misses you/i,
            );
        });
    });

    describe('asking Blob to use an ability', () => {
        /**
         * The rule the row turns on: an ability Blob has not learned is not
         * drawn at all. Not disabled, not greyed, not a placeholder — a slot
         * standing empty is a preview of what is coming, and this screen only
         * ever shows what has happened.
         */
        it('draws no button for an ability Blob has not learned', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ abilities: [] })}
                />,
            );

            expect(screen.queryByRole('button', { name: /wave/i })).toBeNull();
            expect(screen.queryByRole('button', { name: /jump/i })).toBeNull();
        });

        it('draws one once the ladder has announced it', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ abilities: ['wave'] })}
                />,
            );

            expect(
                screen.getByRole('button', { name: /wave/i }),
            ).toBeInTheDocument();
            // Only the one that was earned.
            expect(screen.queryByRole('button', { name: /jump/i })).toBeNull();
        });

        it('plays the ability it names, not some other one', () => {
            const { container } = render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ abilities: ['wave'] })}
                />,
            );

            fireEvent.click(screen.getByRole('button', { name: /wave/i }));

            expect(
                container
                    .querySelector('.blob-anim')
                    ?.getAttribute('data-animation'),
            ).toBe('wave');
        });

        /** Earning an ability adds a button; it never takes one away. */
        it('keeps the two ungated ones alongside it', () => {
            render(
                <CompanionPage
                    bag={bag()}
                    companion={companion({ abilities: ['wave', 'jump'] })}
                />,
            );

            for (const name of [/pet/i, /play/i, /wave/i, /jump/i]) {
                expect(screen.getByRole('button', { name })).toBeEnabled();
            }
        });
    });

    /**
     * Where Blob IS and what Blob has BUILT are independent facts, and the
     * control that moves between them only exists once there is something to
     * go into. A "go inside" button with nothing built would be a door to a
     * room that does not exist — which is the preview this feature refuses.
     */
    it('offers no way inside until something has been built', () => {
        render(
            <CompanionPage
                bag={bag()}
                companion={companion({ scene: 'forest' })}
            />,
        );

        expect(screen.queryByRole('button', { name: 'Go inside' })).toBeNull();
    });

    it('goes inside what was built, and comes back out again', () => {
        render(
            <CompanionPage
                bag={bag({
                    shelter: {
                        built: 'lean-to',
                        label: 'lean-to',
                        offer: null,
                    },
                })}
                companion={companion({ scene: 'forest' })}
            />,
        );

        expect(screen.getByRole('img')).toHaveAttribute('data-scene', 'forest');
        expect(screen.getByRole('img')).not.toHaveAttribute('data-interior');

        // Exact name, not a /go inside/i pattern: ShelterSpot's own control
        // is also named "Go inside the <label>" now, and a loose match finds
        // both of them.
        fireEvent.click(screen.getByRole('button', { name: 'Go inside' }));

        // The scene underneath is unchanged: the forest is always the world.
        expect(screen.getByRole('img')).toHaveAttribute('data-scene', 'forest');
        expect(screen.getByRole('img')).toHaveAttribute(
            'data-interior',
            'lean-to',
        );

        fireEvent.click(screen.getByRole('button', { name: /go outside/i }));

        expect(screen.getByRole('img')).not.toHaveAttribute('data-interior');
    });

    /**
     * Inside is where you are looking, not something you own. A fresh render
     * is the reload, and it always starts outside — the way a modal does.
     */
    it('starts outside every time, because inside is not stored', () => {
        const props = {
            bag: bag({
                shelter: { built: 'cabin', label: 'cabin', offer: null },
            }),
            companion: companion({ scene: 'forest' }),
        };

        const first = render(<CompanionPage {...props} />);
        fireEvent.click(screen.getByRole('button', { name: 'Go inside' }));
        expect(screen.getByRole('img')).toHaveAttribute(
            'data-interior',
            'cabin',
        );

        first.unmount();
        render(<CompanionPage {...props} />);

        expect(screen.getByRole('img')).not.toHaveAttribute('data-interior');
    });

    /** Nothing grows indoors: the clearing's own things are not reachable there. */
    it('draws no clearing while Blob is inside', () => {
        render(
            <CompanionPage
                bag={bag({
                    shelter: { built: 'hut', label: 'hut', offer: null },
                    nodes: [
                        {
                            node: 'reeds',
                            label: 'the reeds',
                            available: 4,
                            band: 'some',
                            skill: 'gather-fibre',
                            met: true,
                            known: true,
                            usable: true,
                        },
                    ],
                })}
                companion={companion({ scene: 'forest' })}
            />,
        );

        expect(
            screen.getByRole('button', { name: /the reeds/i }),
        ).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Go inside' }));

        expect(screen.queryByRole('button', { name: /the reeds/i })).toBeNull();
    });

    /** The place bar names where Blob actually is, not where the record says. */
    it('names the place Blob is standing in', () => {
        render(
            <CompanionPage
                bag={bag({
                    shelter: { built: 'hut', label: 'hut', offer: null },
                })}
                companion={companion({ scene: 'forest' })}
            />,
        );

        expect(screen.getByText('the forest')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Go inside' }));

        expect(screen.getByText('the hut')).toBeInTheDocument();
        expect(screen.queryByText('the forest')).toBeNull();
    });

    /**
     * A control that removes itself must not take the keyboard with it. Going
     * inside unmounts `ShelterSpot`, and focus lands on <body>, so the next Tab
     * restarts at the top of the document.
     *
     * Asserting "not body" rather than naming an element on purpose: the defect
     * IS focus falling to the document, and pinning the replacement element
     * would re-encode the implementation and fail the next time it moves.
     *
     * The mutation that turns this red: delete the `useEffect` block.
     */
    it('keeps the keyboard in the clearing when a hotspot unmounts under it', () => {
        renderClearing({
            bag: { shelter: { built: 'hut', label: 'hut', offer: null } },
        });

        const spot = screen.getByRole('button', { name: /go inside the hut/i });
        spot.focus();
        expect(document.activeElement).toBe(spot);

        fireEvent.click(spot);

        expect(
            screen.queryByRole('button', { name: /go inside the hut/i }),
        ).toBeNull();
        expect(document.activeElement).not.toBe(document.body);
    });

    /**
     * The other half, and the half that makes the fix safe: focus that SURVIVED
     * the click is never stolen.
     *
     * Focus sits on the plinth's control while the SHELTER hotspot is clicked —
     * `fireEvent.click` does not move focus, so this is a click that raises the
     * recovery flag (the hotspot unmounts) while focus is somewhere perfectly
     * good. Recovery must decline to act. Without that, the effect would drag
     * focus to the stage after any qualifying click, which is a worse bug than
     * the one being fixed.
     *
     * The mutation that turns this red: delete the
     * `document.activeElement === document.body` condition, keeping the
     * `recoverFocus.current` gate. Focus is then yanked to `.c-stage` and the
     * final assertion fails.
     */
    it('does not steal focus that survived the click', () => {
        renderClearing({
            bag: { shelter: { built: 'hut', label: 'hut', offer: null } },
        });

        const plinth = screen.getByRole('button', { name: 'Go inside' });
        const spot = screen.getByRole('button', { name: /go inside the hut/i });

        plinth.focus();
        fireEvent.click(spot);

        expect(
            screen.queryByRole('button', { name: /go inside the hut/i }),
        ).toBeNull();
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'Go outside' }),
        );
    });
});

describe('the clearing has no words in it', () => {
    /**
     * The phase's own acceptance criterion. Every node's name was printed in
     * the clearing at a fixed 8px font that did not scale with the svg, which
     * is the label-sizing problem BLOB.md §12 has carried since F1. It is
     * retired by deletion, not by a font rule.
     *
     * The mutation that turns this red: put `{label}` back in the button.
     */
    it('prints no node name over the picture', () => {
        renderClearing();

        expect(screen.queryByText('the reeds')).toBeNull();
        expect(screen.queryByText('the fallen branches')).toBeNull();
        expect(screen.queryByText('the fallen trunk')).toBeNull();
    });

    /**
     * And no amount either — the art carries it. A digit over the picture is
     * the number this phase exists to stop printing.
     *
     * The mutation that turns this red: restore the `<i>{available}</i>`.
     */
    it('prints no amount over the picture', () => {
        renderClearing({
            bag: {
                nodes: [
                    {
                        node: 'reeds',
                        label: 'the reeds',
                        available: 27,
                        band: 'plenty',
                        skill: 'gather-fibre',
                        met: true,
                        known: true,
                        usable: true,
                    },
                ],
            },
        });

        expect(screen.queryByText('27')).toBeNull();
    });

    /**
     * What a screen reader hears is the one thing that does NOT change. The
     * picture is a band; the name is the number behind it, which AT users have
     * today and must not lose to a redraw they cannot see.
     *
     * The mutation that turns this red: drop `, ${available}` from the label,
     * or swap it for the band word.
     */
    it('still tells a screen reader exactly how much is standing', () => {
        renderClearing({
            bag: {
                nodes: [
                    {
                        node: 'reeds',
                        label: 'the reeds',
                        available: 27,
                        band: 'plenty',
                        skill: 'gather-fibre',
                        met: true,
                        known: true,
                        usable: true,
                    },
                ],
            },
        });

        expect(
            screen.getByRole('button', { name: 'the reeds, 27' }),
        ).toBeInTheDocument();
    });

    /**
     * A node with nothing at it is named without a number. A zero would be a
     * count of what you have not got — the rule the old `available > 0` guard
     * on the printed count already followed, carried over to the name.
     */
    it('names an empty node without a number', () => {
        renderClearing();

        expect(
            screen.getByRole('button', { name: 'the reeds' }),
        ).toBeInTheDocument();
    });

    /**
     * The control sits on the art's own centre, not the base centre
     * `spec.at` names — `.c-node` is translated by -50%,-50%, and the art
     * hangs above the point the thing stands on rather than around it, the
     * same contract `positions the shelter control on the art` above pins
     * for the shelter's own hotspot. It is also sized to its OWN cell, so it
     * scales with the stage rather than being right at one width. Both are
     * derived from `SCENES.forest.nodes` and `nodeCell` rather than pasted,
     * so this only fails on a wrong derivation and survives a deliberate
     * coordinate change. `toHaveClass`, not `toContain`, because a template
     * literal that eats its leading space ships `class="c-nodec-node--art"`
     * and a substring check passes on that.
     *
     * The mutations that turn this red: shift every node hotspot 20 room
     * units right, or size every hotspot with
     * `roomSize(SHELTER_CELL, SHELTER_CELL)` instead of its own cell.
     */
    it('sizes each node control to its own art', () => {
        renderClearing();

        const spot = screen.getByRole('button', { name: 'the reeds' });

        expect(spot).toHaveClass('c-node', 'c-node--art');
        expect(spot).not.toHaveClass('is-known');

        const spec = SCENES.forest.nodes.find((node) => node.node === 'reeds')!;
        const cell = nodeCell('reeds')!;
        const expectedAt = roomOffset(spec.at[0], spec.at[1] - cell[1] / 2);
        const expectedSize = roomSize(cell[0], cell[1]);

        expect(spot.style.left).toBe(expectedAt.left);
        expect(spot.style.top).toBe(expectedAt.top);
        expect(spot.style.width).toBe(expectedSize.width);
        expect(spot.style.height).toBe(expectedSize.height);
    });
});

describe('the clearing harness', () => {
    /**
     * The guard's own guard. Without this, `renderClearing` could stop
     * checking and nothing would notice — which is precisely the failure
     * mode it exists to end.
     *
     * The mutation that turns this red: delete the `if` block in
     * `companion.harness.tsx`.
     */
    it('refuses to hand back an interior', () => {
        expect(() => renderClearing({ companion: { scene: 'cabin' } })).toThrow(
            /the clearing did not render/,
        );
    });

    it('renders the clearing without being told the scene', () => {
        renderClearing();

        expect(screen.getByRole('img')).toHaveAttribute('data-scene', 'forest');
    });
});
