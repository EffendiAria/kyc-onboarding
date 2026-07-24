<?php

namespace Database\Seeders;

use App\Models\KycQuestion;
use Illuminate\Database\Seeder;

class KycQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            [
                'key' => 'purpose_of_engagement',
                'label' => 'What is the purpose of engaging our services?',
                'help_text' => null,
                'input_type' => 'textarea',
                'options' => null,
                'order' => 10,
            ],
            [
                'key' => 'nature_of_business_activity',
                'label' => 'Describe the nature of the company\'s business activities.',
                'help_text' => 'Provide enough detail to distinguish this from the registered business activity codes.',
                'input_type' => 'textarea',
                'options' => null,
                'order' => 20,
            ],
            [
                'key' => 'source_of_funds',
                'label' => 'What is the primary source of the company\'s funds?',
                'help_text' => null,
                'input_type' => 'select',
                'options' => ['Business operating income', 'Shareholder capital injection', 'Loan financing', 'Investment proceeds', 'Other'],
                'order' => 30,
            ],
            [
                'key' => 'expected_annual_turnover',
                'label' => 'What is the company\'s expected annual turnover?',
                'help_text' => null,
                'input_type' => 'select',
                'options' => ['Below S$1 million', 'S$1 million – S$10 million', 'S$10 million – S$50 million', 'Above S$50 million'],
                'order' => 40,
            ],
            [
                'key' => 'tax_residency_confirmation',
                'label' => 'Is the company tax resident in Singapore?',
                'help_text' => null,
                'input_type' => 'radio',
                'options' => ['Yes', 'No', 'Not sure'],
                'order' => 50,
            ],
            [
                'key' => 'regulatory_licence_held',
                'label' => 'Does the company hold any regulatory licences (e.g. MAS, IRAS)?',
                'help_text' => 'If yes, details will be requested separately.',
                'input_type' => 'radio',
                'options' => ['Yes', 'No'],
                'order' => 60,
            ],
        ];

        foreach ($questions as $question) {
            KycQuestion::updateOrCreate(
                ['key' => $question['key']],
                $question + ['active' => true]
            );
        }
    }
}
