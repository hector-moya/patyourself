import { Form } from '@inertiajs/react';
import { useState } from 'react';

import { update } from '@/actions/App/Http/Controllers/IntentionController';
import { ConcludeExperimentForm } from '@/patyourself/loops/conclude-experiment-form';
import { EditLoopForm } from '@/patyourself/loops/edit-loop-form';
import { StartExperimentForm } from '@/patyourself/loops/start-experiment-form';
import { Button } from '@/patyourself/primitives';
import { SectionHeading } from '@/patyourself/strategy-timeline';
import type { IntentionData, StrategyData } from '@/patyourself/types';

/** One workflow the loop may record through, straight from the server registry. */
export interface WorkflowOptionData {
    name: string;
    label: string;
}

interface LoopSettingsProps {
    intention: IntentionData;
    workflows: WorkflowOptionData[];
    /**
     * The active unconcluded version, when the verdict is not already in the
     * experiment card. Undefined when there is none, or when the version is
     * under review and the card holds the question instead.
     */
    endableExperiment: StrategyData | undefined;
    /** Whether a strategy exists to supersede. */
    canStartNext: boolean;
    /** Running actions the next experiment would keep. */
    actionCount: number;
    currentCadence: string | null;
}

/**
 * The rare and consequential controls, in one place.
 *
 * Most of these used to sit loose in the column between the actions and the
 * outcome history, each competing for the same attention as the record itself:
 * a workflow picker, a start-the-next-experiment disclosure, and — before the
 * verdict was conditioned — a full verdict form near the top of the screen.
 * Correcting the loop and stopping it joined them for the same reason: none of
 * it is the day's business.
 *
 * One disclosure rather than several: a screen with three collapsed things on
 * it reads as three things you have not done.
 *
 * There is no delete. It takes the experiments, actions and outcomes with it,
 * and archiving already puts a loop away without losing any of them.
 */
export function LoopSettings({
    intention,
    workflows,
    endableExperiment,
    canStartNext,
    actionCount,
    currentCadence,
}: LoopSettingsProps) {
    return (
        <details data-testid="loop-settings">
            <summary className="ds-label cursor-pointer">Loop settings</summary>

            <div className="mt-4 flex flex-col gap-6">
                <TheLoop intention={intention} />

                {workflows.length > 0 && (
                    <Recording
                        loopId={intention.id}
                        current={intention.workflow}
                        workflows={workflows}
                    />
                )}

                {canStartNext && (
                    <section>
                        <SectionHeading>
                            Start the next experiment
                        </SectionHeading>
                        <StartExperimentForm
                            loopId={intention.id}
                            actionCount={actionCount}
                            currentCadence={currentCadence}
                        />
                    </section>
                )}

                {endableExperiment && (
                    <section>
                        <SectionHeading>
                            End this experiment early
                        </SectionHeading>
                        <ConcludeExperimentForm
                            strategyId={endableExperiment.id}
                            isUnderReview={false}
                        />
                    </section>
                )}

                {intention.status !== 'archived' && (
                    <StopLoop
                        loopId={intention.id}
                        running={intention.status === 'active'}
                    />
                )}
            </div>
        </details>
    );
}

/** What the loop says it is, behind one press: it is read far more than edited. */
function TheLoop({ intention }: { intention: IntentionData }) {
    const [editing, setEditing] = useState(false);

    return (
        <section>
            <SectionHeading>The loop</SectionHeading>

            {editing ? (
                <EditLoopForm
                    intention={intention}
                    onDone={() => setEditing(false)}
                />
            ) : (
                <Button variant="secondary" onClick={() => setEditing(true)}>
                    Edit this loop
                </Button>
            )}
        </section>
    );
}

/**
 * Pausing and archiving. Neither asks twice, because neither loses anything:
 * the loop page offers to activate whatever is not running.
 */
function StopLoop({ loopId, running }: { loopId: number; running: boolean }) {
    return (
        <section data-testid="stop-loop" className="flex flex-col gap-4">
            <SectionHeading>Stop this loop</SectionHeading>

            {running && (
                <StatusButton
                    loopId={loopId}
                    status="paused"
                    label="Pause loop"
                    hint="Stops its schedule and reminders until you activate it again."
                />
            )}
            <StatusButton
                loopId={loopId}
                status="archived"
                label="Archive loop"
                hint="For a loop you are done with. Nothing is deleted, and it stays in Loops under “Not running”."
            />
        </section>
    );
}

function StatusButton({
    loopId,
    status,
    label,
    hint,
}: {
    loopId: number;
    status: 'paused' | 'archived';
    label: string;
    hint: string;
}) {
    return (
        <Form {...update.form(loopId)} className="flex flex-col gap-1">
            {({ processing }) => (
                <>
                    <input type="hidden" name="status" value={status} />
                    <div className="self-start">
                        <Button
                            type="submit"
                            variant="secondary"
                            disabled={processing}
                        >
                            {label}
                        </Button>
                    </div>
                    <p className="text-sm text-muted-foreground">{hint}</p>
                </>
            )}
        </Form>
    );
}

/**
 * What this loop records, on top of whether it happened.
 *
 * "Nothing extra" is the first option and the one a loop already has:
 * recording nothing extra is what almost every loop does, forever, and the
 * control must not read as a field left blank.
 *
 * The options come from the server registry and are never typed. A free-text
 * tag was the earlier answer and it failed silently on `Gym`, `gimnasio` or a
 * trailing space, with nothing on screen to say why — see
 * `UpdateIntentionRequest`, which validates against the same list this is
 * drawn from.
 */
function Recording({
    loopId,
    current,
    workflows,
}: {
    loopId: number;
    current: string | null;
    workflows: WorkflowOptionData[];
}) {
    return (
        <section data-testid="workflow-picker">
            <SectionHeading>Recording</SectionHeading>

            <Form
                {...update.form(loopId)}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-2"
            >
                {({ processing }) => (
                    <>
                        <label htmlFor="loop-workflow" className="sr-only">
                            What this loop records
                        </label>
                        <select
                            id="loop-workflow"
                            name="workflow"
                            defaultValue={current ?? ''}
                            className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm"
                        >
                            <option value="">Nothing extra</option>
                            {workflows.map((workflow) => (
                                <option
                                    key={workflow.name}
                                    value={workflow.name}
                                >
                                    {workflow.label}
                                </option>
                            ))}
                        </select>

                        <p className="text-sm text-muted-foreground">
                            Most loops record nothing extra — the outcome is the
                            whole record. A workflow adds somewhere to write
                            down what happened during an occasion. Changing this
                            keeps everything already written.
                        </p>

                        <div className="self-start">
                            <Button type="submit" disabled={processing}>
                                Save
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}
