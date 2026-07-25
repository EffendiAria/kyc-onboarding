<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['reference_number', 'resume_token', 'status', 'current_step', 'submitted_at', 'locked_at'])]
class OnboardingCase extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function companyProfile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function kycAnswers(): HasMany
    {
        return $this->hasMany(KycAnswer::class);
    }

    public function supportingDocuments(): HasMany
    {
        return $this->hasMany(SupportingDocument::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function myInfoTransactions(): HasMany
    {
        return $this->hasMany(MyInfoTransaction::class);
    }

    public function declarations(): HasMany
    {
        return $this->hasMany(Declaration::class);
    }

    public function latestDeclaration(): HasOne
    {
        return $this->hasOne(Declaration::class)->latestOfMany('version');
    }

    public function applicantProfile(): HasOne
    {
        return $this->hasOne(ApplicantProfile::class);
    }

    public function authorisationEvents(): HasMany
    {
        return $this->hasMany(AuthorisationEvent::class);
    }

    public function submissionSnapshots(): HasMany
    {
        return $this->hasMany(SubmissionSnapshot::class);
    }

    public function screeningResults(): HasMany
    {
        return $this->hasMany(ScreeningResult::class);
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class);
    }

    public function complianceDecisions(): HasMany
    {
        return $this->hasMany(ComplianceDecision::class);
    }

    public function caseNotes(): HasMany
    {
        return $this->hasMany(CaseNote::class);
    }

    public function appointmentLetter(): HasOne
    {
        return $this->hasOne(AppointmentLetter::class);
    }

    public function paymentRecord(): HasOne
    {
        return $this->hasOne(PaymentRecord::class);
    }

    public function auditTrailEntries(): HasMany
    {
        return $this->hasMany(AuditTrailEntry::class);
    }

    public function signatureRequests(): HasMany
    {
        return $this->hasMany(SignatureRequest::class);
    }

    public function signedDocuments(): HasMany
    {
        return $this->hasMany(SignedDocument::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function getRouteKeyName(): string
    {
        return 'resume_token';
    }
}
