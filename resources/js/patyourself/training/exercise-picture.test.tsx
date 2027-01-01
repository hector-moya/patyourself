import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import ExercisePicture, { PictureCredit } from './exercise-picture';

describe('ExercisePicture', () => {
    beforeEach(() => {
        vi.spyOn(HTMLMediaElement.prototype, 'play').mockResolvedValue();
        vi.stubGlobal('matchMedia', () => ({ matches: false }));
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
    });

    it('plays a video', () => {
        render(<ExercisePicture src="/a.mp4" name="Bench press" />);

        expect(screen.getByTestId('exercise-animation')).toBeInTheDocument();
        expect(screen.queryByRole('img')).not.toBeInTheDocument();
    });

    it('shows a drawing as a still, with nothing to pause', () => {
        render(<ExercisePicture src="/a.png" name="Upright row" />);

        expect(
            screen.getByRole('img', {
                name: 'Upright row, start and end of the movement',
            }),
        ).toHaveAttribute('src', '/a.png');
        expect(
            screen.queryByTestId('exercise-animation'),
        ).not.toBeInTheDocument();
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });

    it('goes away when the drawing cannot be loaded', () => {
        render(<ExercisePicture src="/gone.png" name="Upright row" />);

        fireEvent.error(screen.getByRole('img'));

        expect(screen.queryByRole('img')).not.toBeInTheDocument();
    });
});

/** Two makers, two licences: each picture names its own. */
describe('PictureCredit', () => {
    it('names the maker of the animations', () => {
        render(<PictureCredit src="/a.mp4" />);

        expect(screen.getByText(/Robin Jüngerich/)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'CC BY 4.0' })).toHaveAttribute(
            'href',
            'https://creativecommons.org/licenses/by/4.0/',
        );
        expect(screen.queryByText(/Everkinetic/)).not.toBeInTheDocument();
    });

    it('names the maker of the drawings', () => {
        render(<PictureCredit src="/a.png" />);

        expect(screen.getByText(/Everkinetic/)).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'CC BY-SA 3.0' }),
        ).toHaveAttribute(
            'href',
            'https://creativecommons.org/licenses/by-sa/3.0/',
        );
        expect(screen.queryByText(/Robin Jüngerich/)).not.toBeInTheDocument();
    });
});
