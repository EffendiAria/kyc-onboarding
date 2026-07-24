<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "Helvetica", sans-serif; font-size: 12px; color: #1c1f26; padding: 40px; }
        .ref { text-align: right; color: #6b7280; font-size: 11px; margin-bottom: 30px; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .date { color: #6b7280; margin-bottom: 24px; }
        .addressee { margin-bottom: 24px; }
        p { line-height: 1.6; }
        table { width: 100%; margin: 24px 0; border-collapse: collapse; }
        td { padding: 6px 0; border-bottom: 1px solid #e5e7eb; }
        td.label { color: #6b7280; width: 200px; }
        .signature-block { margin-top: 60px; }
        .signature-line { border-top: 1px solid #1c1f26; width: 240px; margin-top: 40px; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="ref">Reference: {{ $ReferenceNumber }}</div>

    <h1>Letter of Appointment</h1>
    <div class="date">{{ $AppointmentDate }}</div>

    <div class="addressee">
        {{ $ApplicantName }}<br>
        {{ $ApplicantCapacity ? ucwords(str_replace('_', ' ', $ApplicantCapacity)) : '' }}<br>
        {{ $CompanyName }}
    </div>

    <p>Dear {{ $ApplicantName }},</p>

    <p>We are pleased to confirm the appointment of our firm to provide corporate secretarial and compliance
        services to <strong>{{ $CompanyName }}</strong> ("the Company"), on the terms set out below and in the
        accompanying engagement documents.</p>

    <table>
        <tr><td class="label">Company Name</td><td>{{ $CompanyName }}</td></tr>
        <tr><td class="label">Registration Number (UEN)</td><td>{{ $RegistrationNo }}</td></tr>
        <tr><td class="label">Registered Address</td><td>{{ $RegisteredAddress }}</td></tr>
        <tr><td class="label">Appointed Representative</td><td>{{ $ApplicantName }}</td></tr>
    </table>

    <p>Please review this letter alongside the full engagement documents. Your signature below (or via Singpass,
        where applicable) confirms your acceptance of this appointment on behalf of the Company.</p>

    <div class="signature-block">
        <div class="signature-line">Authorised Signature</div>
    </div>
</body>
</html>
