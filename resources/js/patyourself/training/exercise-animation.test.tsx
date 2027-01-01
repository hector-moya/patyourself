import { act, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import ExerciseAnimation from './exercise-animation';

const play = vi.fn(() => Promise.resolve());
const pause = vi.fn();

/** jsdom has no media playback, so the element's own two controls are stood in
 *  for. What it reports back is fired by each test. */
function withReducedMotion(reduced: boolean) {
    vi.stubGlobal('matchMedia', (query: string) => ({
        matches: reduced && query.includes('prefers-reduced-motion'),
    }));
}

const video = () => screen.getByTestId<HTMLVideoElement>('exercise-animation');

describe('ExerciseAnimation', () => {
    beforeEach(() => {
        play.mockClear();
        pause.mockClear();
        vi.spyOn(HTMLMediaElement.prototype, 'play').mockImplementation(play);
        vi.spyOn(HTMLMediaElement.prototype, 'pause').mockImplementation(pause);
        withReducedMotion(false);
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
    });

    it('plays by itself, silently, in place and over again', () => {
        render(<ExerciseAnimation src="/a.mp4" name="Bench press" />);

        expect(video()).toHaveAttribute('src', '/a.mp4');
        expect(video()).toHaveAccessibleName('Bench press, animation');
        expect(video().muted).toBe(true);
        expect(video()).toHaveAttribute('loop');
        expect(video()).toHaveAttribute('playsinline');
        expect(play).toHaveBeenCalledOnce();
    });

    it('stays still for someone who asked for less motion, until they play it', () => {
        withReducedMotion(true);
        render(<ExerciseAnimation src="/a.mp4" name="Bench press" />);

        expect(play).not.toHaveBeenCalled();

        fireEvent.click(
            screen.getByRole('button', { name: 'Play the animation' }),
        );
        expect(play).toHaveBeenCalledOnce();
    });

    it('can be paused', () => {
        render(<ExerciseAnimation src="/a.mp4" name="Bench press" />);
        act(() => {
            fireEvent.play(video());
        });

        fireEvent.click(
            screen.getByRole('button', { name: 'Pause the animation' }),
        );

        expect(pause).toHaveBeenCalledOnce();
    });

    /** A file that will not load must not leave a grey box over the sets. */
    it('goes away when the file cannot be loaded', () => {
        render(<ExerciseAnimation src="/gone.mp4" name="Bench press" />);

        fireEvent.error(video());

        expect(
            screen.queryByTestId('exercise-animation'),
        ).not.toBeInTheDocument();
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });
});
