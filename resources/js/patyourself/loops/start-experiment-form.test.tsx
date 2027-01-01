import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';
import { StartExperimentForm } from './start-experiment-form';

describe('StartExperimentForm', () => {
    it('names the current cadence in the keep option so the choice is legible', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence="daily at 19:00"
            />,
        );

        expect(
            screen.getByLabelText(
                /keep the current cadence \(daily at 19:00\)/i,
            ),
        ).toBeInTheDocument();
    });

    it('hides the schedule fields until the cadence is being changed', async () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence="daily at 19:00"
            />,
        );

        expect(screen.queryByLabelText(/what to do/i)).not.toBeInTheDocument();

        await userEvent.click(screen.getByLabelText(/set a new cadence/i));

        expect(screen.getByLabelText(/what to do/i)).toBeInTheDocument();
    });

    it('offers the four points of the chain and nothing else', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence={null}
            />,
        );

        const options = Array.from(
            screen
                .getByLabelText(/where in the chain/i)
                .querySelectorAll('option'),
        );

        expect(options.map((o) => o.getAttribute('value'))).toEqual([
            'cue',
            'craving',
            'response',
            'reward',
        ]);
        // Worded as the New loop form and the chain above it word them.
        expect(options.map((o) => o.textContent)).toEqual([
            'Cue',
            'Craving',
            'Response',
            'Reward',
        ]);
    });

    it('does not present the review window as a countdown when left empty', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence={null}
            />,
        );

        expect(
            screen.getByText(/leave this empty to run it open-ended/i),
        ).toBeInTheDocument();
    });

    /**
     * There is no cadence to name when the loop has no active action — the
     * keep option must still read cleanly, not with a dangling "()".
     */
    it('keeps the option legible with no active action to name', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence={null}
            />,
        );

        expect(
            screen.getByLabelText(/^keep the current cadence$/i),
        ).toBeInTheDocument();
    });

    /**
     * Coverage gap flagged in review: the other tests here only exercise the
     * `clock` kind on the change-cadence path. The anchored kind is a real,
     * backend-supported branch and needs its own fields to show — and the
     * clock-only fields to disappear — when it is selected.
     */
    it('shows the anchor field, and not the time/recurrence fields, for an anchored cadence', async () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence="daily at 19:00"
            />,
        );

        await userEvent.click(screen.getByLabelText(/set a new cadence/i));
        await userEvent.selectOptions(
            screen.getByLabelText(/when/i),
            'anchored',
        );

        expect(screen.getByLabelText(/after what/i)).toBeInTheDocument();
        expect(screen.queryByLabelText(/^time$/i)).not.toBeInTheDocument();
        expect(screen.queryByLabelText(/how often/i)).not.toBeInTheDocument();
    });

    /**
     * With several actions "the current cadence" names only one of them, and
     * says nothing about what happens to the rest.
     */
    it('says every action is kept when the loop has several', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={3}
                currentCadence="daily at 23:30"
            />,
        );

        expect(
            screen.getByLabelText(/keep the 3 current actions/i),
        ).toBeChecked();
        expect(screen.queryByText(/daily at 23:30/i)).not.toBeInTheDocument();
    });

    it('warns that a new cadence retires them all', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={3}
                currentCadence={null}
            />,
        );

        expect(
            screen.getByLabelText(/set a new cadence/i),
        ).toHaveAccessibleDescription(/retires them .* one new action/i);
    });

    it('has nothing to warn about with a single action', () => {
        render(
            <StartExperimentForm
                loopId={1}
                actionCount={1}
                currentCadence={null}
            />,
        );

        expect(screen.queryByText(/retires them/i)).not.toBeInTheDocument();
    });
});
