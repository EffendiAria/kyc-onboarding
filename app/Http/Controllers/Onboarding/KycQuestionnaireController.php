<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\KycQuestion;
use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KycQuestionnaireController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'kyc_questionnaire')) {
            return $redirect;
        }

        $questions = KycQuestion::active()->get();
        $answers = $case->kycAnswers()->pluck('value', 'kyc_question_id');

        return view('onboarding.kyc-questionnaire', compact('case', 'questions', 'answers'));
    }

    public function store(Request $request, OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'kyc_questionnaire')) {
            return $redirect;
        }

        $questions = KycQuestion::active()->get();

        $rules = [];
        foreach ($questions as $question) {
            $rules["answers.{$question->id}"] = ['required', 'string'];
        }

        $data = $request->validate($rules);

        foreach ($data['answers'] ?? [] as $questionId => $value) {
            $case->kycAnswers()->updateOrCreate(
                ['kyc_question_id' => $questionId],
                ['value' => $value]
            );
        }

        $this->orchestrator()->markStepComplete($case, 'kyc_questionnaire');

        return redirect()->route('onboarding.documents', $case);
    }
}
