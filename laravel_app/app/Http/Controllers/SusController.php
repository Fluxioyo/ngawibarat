<?php

namespace App\Http\Controllers;

use App\Models\SusResponse;
use App\Services\SusScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SusController extends Controller
{
    private array $questions = [
        1 => 'Saya berpikir akan sering menggunakan sistem ini.',
        2 => 'Saya merasa sistem ini terlalu rumit untuk digunakan.',
        3 => 'Saya merasa sistem ini mudah digunakan.',
        4 => 'Saya membutuhkan bantuan orang lain untuk dapat menggunakan sistem ini.',
        5 => 'Saya merasa fitur-fitur dalam sistem ini terintegrasi dengan baik.',
        6 => 'Saya merasa terdapat terlalu banyak ketidakkonsistenan dalam sistem ini.',
        7 => 'Saya merasa kebanyakan orang akan dapat mempelajari penggunaan sistem ini dengan cepat.',
        8 => 'Saya merasa sistem ini membingungkan untuk digunakan.',
        9 => 'Saya merasa percaya diri ketika menggunakan sistem ini.',
        10 => 'Saya perlu mempelajari banyak hal sebelum dapat menggunakan sistem ini.',
    ];

    public function create(): View
    {
        return view('sus', ['questions' => $this->questions]);
    }

    public function store(Request $request, SusScoringService $scoring)
    {
        $rules = [];
        for ($i = 1; $i <= 10; $i++) {
            $rules['q' . $i] = 'required|integer|min:1|max:5';
        }
        $validated = Validator::make($request->all(), $rules);
        if ($validated->fails()) {
            return back()->withErrors($validated)->withInput();
        }

        $respondentKey = hash('sha256', $request->session()->getId());
        if (SusResponse::where('respondent_key', $respondentKey)->exists()) {
            return redirect()->route('sus.thanks')->with('notice', 'Anda sudah mengirim satu tanggapan.');
        }

        $answers = [];
        foreach ($validated->validated() as $key => $response) {
            $number = (int) substr($key, 1);
            $answers[$number] = (int) $response;
        }
        $score = $scoring->score($answers);
        $record = SusResponse::create([
            'respondent_key' => $respondentKey,
            'sus_score' => $score,
        ]);
        foreach ($answers as $number => $response) {
            $record->answers()->create([
                'question_number' => $number,
                'response' => $response,
            ]);
        }
        return redirect()->route('sus.thanks');
    }

    public function thanks(): View
    {
        return view('sus_thanks');
    }

    public function login(): View
    {
        return view('sus_login');
    }

    public function authenticate(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        $passwordHash = config('sus.admin_password_hash');
        if (!is_string($passwordHash) || $passwordHash === '' || !Hash::check($request->string('password')->toString(), $passwordHash)) {
            return back()->withErrors(['password' => 'Password tidak valid.'])->withInput();
        }
        $request->session()->regenerate();
        $request->session()->put('sus_admin_authenticated', true);
        return redirect()->route('sus.results');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('sus.login');
    }

    public function results(): View
    {
        $responses = SusResponse::latest()->get();
        $count = $responses->count();
        $average = $count ? round($responses->avg('sus_score'), 2) : null;
        $distribution = [0, 0, 0, 0, 0];
        foreach ($responses as $response) {
            $index = min(4, max(0, (int) floor($response->sus_score / 20)));
            $distribution[$index]++;
        }
        return view('sus_results', [
            'responses' => $responses,
            'count' => $count,
            'average' => $average,
            'distribution' => $distribution,
        ]);
    }
}
