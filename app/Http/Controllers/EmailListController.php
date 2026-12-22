<?php

namespace App\Http\Controllers;

use App\Models\EmailList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmailListController extends Controller
{
    public function index()
    {
        $search = request()->get('search');
        $withTrashed = request()->get('withTrashed', false);

        $emailLists = EmailList::query()
            ->withCount('subscribers')
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('id', '=', $search)
            ))
            ->paginate(5)
            ->appends(compact('search', 'withTrashed'));

        return view('email-list.index', [
            'emailLists' => $emailLists,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('email-list.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'max:255'],
            'file' => ['required', 'file', 'mimetypes:text/plain,text/csv'],
        ]);

        $subscribers = $this->getSubscribersFromCsvFile($request->file('file'));

        if (empty($subscribers)) {
            throw ValidationException::withMessages([
                'file' => __('The file does not contain any valid "Name;Email" line.'),
            ]);
        }

        DB::transaction(function () use ($request, $subscribers) {
            $emailList = EmailList::query()->create([
                'title' => $request->title,
            ]);

            $emailList->subscribers()->createMany($subscribers);
        });

        return to_route('email-list.index');
    }

    /**
     * Read a "Name;Email" CSV file, skipping the header, malformed lines,
     * invalid e-mails and duplicates.
     *
     * @return array<int, array{name: string, email: string}>
     */
    private function getSubscribersFromCsvFile(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $subscribers = [];

        while (($row = fgetcsv($handle, null, ';', '"', '\\')) !== false) {
            $name = trim($row[0] ?? '');
            $email = mb_strtolower(trim($row[1] ?? ''));

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || isset($subscribers[$email])) {
                continue;
            }

            $subscribers[$email] = [
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
            ];
        }

        fclose($handle);

        return array_values($subscribers);
    }

    public function destroy(EmailList $emailList)
    {
        DB::transaction(function () use ($emailList) {
            $emailList->subscribers()->delete();
            $emailList->delete();
        });

        return to_route('email-list.index');
    }
}
