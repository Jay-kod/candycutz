@extends('mail.layouts.candycutz-luxury')

@section('title', 'Verify Your Email Address — CandyCutz')

@section('preheader', 'Your 6-digit CandyCutz verification code is '.$otp.'. Verify your email to unlock instant bookings.')

@section('content')
    <div class="summary-pill" style="display: inline-block; background-color: rgba(212, 175, 55, 0.14); color: #E6C15A; border: 1px solid rgba(212, 175, 55, 0.42); padding: 5px 14px; border-radius: 9999px; font-size: 10px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; margin-bottom: 16px;">
        &#10022; Account Security &amp; Verification
    </div>

    <h2 class="headline" style="font-size: 22px; font-weight: 700; color: #FFFFFF; margin-top: 0; margin-bottom: 12px; line-height: 1.35;">
        Verify Your Email Address
    </h2>

    <p class="body-text" style="color: #D1D5DB; font-size: 14px; line-height: 1.65; margin: 0 0 18px;">
        Hello {{ $userName ?? 'Valued Client' }},
    </p>

    <p class="body-text" style="color: #D1D5DB; font-size: 14px; line-height: 1.65; margin: 0 0 22px;">
        Please verify your email address to secure your CandyCutz account. Once confirmed, this address receives your appointment confirmations, digital receipts, and priority chair updates.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 24px 0;">
        <tr>
            <td align="center" style="background: linear-gradient(180deg, #161924 0%, #11131B 100%); background-color: #151822; border: 1px solid #2A2E3D; border-top: 2px solid #D4AF37; border-radius: 14px; padding: 26px 18px;">
                <p style="font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: #9CA3AF; margin: 0 0 12px 0; font-weight: 700;">
                    6-Digit Verification Code
                </p>

                <div style="display: inline-block; font-family: 'Courier New', Courier, monospace; font-size: 36px; font-weight: 800; letter-spacing: 10px; color: #E6C15A; background-color: #0B0D13; border: 1px solid rgba(212, 175, 55, 0.35); border-radius: 10px; padding: 14px 22px; -webkit-user-select: all; user-select: all;">
                    {{ $otp }}
                </div>

                <p style="font-size: 11px; color: #9CA3AF; margin: 14px 0 0 0;">
                    Tap or double-click the code to copy &bull; Expires in <strong style="color: #E5E7EB;">15 minutes</strong>
                </p>
            </td>
        </tr>
    </table>

    <p style="font-size: 13px; color: #9CA3AF; line-height: 1.6; text-align: center; margin: 0 0 18px;">
        Prefer one-click confirmation? Verify your account directly using the button below:
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 20px 0 26px;">
        <tr>
            <td align="center">
                <a href="{{ $verificationUrl }}" class="btn-gold" style="display: inline-block; background: linear-gradient(135deg, #E6C15A 0%, #C89B2B 100%); background-color: #D4AF37; color: #0A0A0C !important; font-weight: 800; font-size: 14px; letter-spacing: 0.4px; padding: 14px 36px; border-radius: 10px; text-decoration: none; text-align: center; box-shadow: 0 6px 20px rgba(212, 175, 55, 0.32);">
                    Verify Email Address
                </a>
            </td>
        </tr>
    </table>

    <div class="details-box" style="background-color: #151721; border-radius: 10px; border-left: 3px solid #D4AF37; padding: 14px 16px; margin: 0 0 18px; border-top: 1px solid #222533; border-right: 1px solid #222533; border-bottom: 1px solid #222533;">
        <p style="color: #D1D5DB; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 6px;">
            Button not working?
        </p>
        <p style="color: #9CA3AF; font-size: 11px; line-height: 1.5; margin: 0; word-break: break-all;">
            Copy and paste this verification link into your browser:<br />
            <a href="{{ $verificationUrl }}" style="color: #E6C15A; text-decoration: underline;">{{ $verificationUrl }}</a>
        </p>
    </div>

    <p style="color: #6B7280; font-size: 11px; line-height: 1.55; margin: 0;">
        If you did not create or update an account with CandyCutz, no further action is needed and you can safely disregard this email.
    </p>
@endsection
