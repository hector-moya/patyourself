<?php

namespace App\Http\Controllers;

use App\Actions\LogAction;
use App\Models\Occurrence;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Answers a reminder from the email, without a login.
 *
 * The app's only unauthenticated write. Protected by a signed URL that expires
 * in seven days, and effectively single-use: an occasion that already carries an
 * outcome is not written again, which also makes a double click correct.
 *
 * Opening the link only asks; the button on the page it opens is what records.
 * Mail scanners and link previews open every address in a message, and one of
 * them must not be able to answer for the person in a record that cannot be
 * changed afterwards.
 *
 * `failed` is deliberately absent. A failure has to carry the user's own stated
 * reason, and a one-click failure would either drop it or invent it — so the
 * mail deep-links into the app for that one.
 */
class QuickLogController extends Controller
{
    /** What the button says for each outcome a link can carry. */
    private const ONE_CLICK_OUTCOMES = [
        'completed' => 'Record as done',
        'skipped' => "Record that it didn't happen",
    ];

    public function show(Request $request, Occurrence $occurrence, string $outcome): View
    {
        $button = $this->buttonFor($outcome);

        if ($occurrence->isLogged()) {
            return $this->answered($occurrence, alreadyLogged: true);
        }

        $action = $occurrence->action;
        $timezone = $action->intention->user->timezone ?? (string) config('app.timezone');

        return view('quick-log-confirm', [
            'title' => $action->title,
            'when' => $occurrence->scheduled_for->timezone($timezone)->format('D j M, H:i'),
            'button' => $button,
            // The same signed address: the signature covers where it points and
            // when it expires, whichever way it is sent.
            'confirmUrl' => $request->fullUrl(),
            'occasionUrl' => route('training.session.show', $occurrence),
        ]);
    }

    public function store(Occurrence $occurrence, string $outcome, LogAction $logAction): View
    {
        $this->buttonFor($outcome);

        // Idempotent by reading the record rather than by storing new state:
        // this is what gives the signed link single-use semantics, and it makes
        // a double click correct instead of a second write.
        if ($occurrence->isLogged()) {
            return $this->answered($occurrence, alreadyLogged: true);
        }

        $logAction->handle(
            $occurrence->action->intention->user,
            $occurrence->action,
            ['outcome' => $outcome],
            $occurrence,
        );

        return $this->answered($occurrence->load('log'), alreadyLogged: false);
    }

    /** The page for an occasion that has its outcome, from this press or before. */
    private function answered(Occurrence $occurrence, bool $alreadyLogged): View
    {
        return view('quick-log', [
            'title' => $occurrence->action->title,
            'outcome' => $occurrence->log->outcome,
            'alreadyLogged' => $alreadyLogged,
            'recordUrl' => route('loops.record', $occurrence->action->intention_id),
        ]);
    }

    /** Refuses an outcome no link may carry, signed or not. */
    private function buttonFor(string $outcome): string
    {
        return self::ONE_CLICK_OUTCOMES[$outcome] ?? throw new NotFoundHttpException;
    }
}
