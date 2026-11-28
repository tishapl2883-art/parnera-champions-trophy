@extends('layouts.app')
@section('title', 'Player Registration')
@section('content')
<h1 class="title">Player Registration</h1>
@if ($site['registration_open'] !== '1')
    <div class="card empty">Registration is closed. Please contact the organiser.</div>
@else
<form class="card form" method="post" action="{{ route('register') }}" enctype="multipart/form-data" data-once>
    @csrf
    <label class="full">Full name *<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
    <label>Mobile number *<input name="mobile" value="{{ old('mobile') }}" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" required></label>
    <label>Village / Faliya *<input name="village" value="{{ old('village') }}" maxlength="100" required></label>
    @foreach (['role' => ['Playing role', \App\Models\Player::ROLES], 'batting_style' => ['Batting style', \App\Models\Player::BATTING], 'bowling_style' => ['Bowling style', \App\Models\Player::BOWLING], 'tshirt_size' => ['T-shirt size', \App\Models\Player::SIZES]] as $field => [$label, $options])
        <label>{{ $label }} *
            <select name="{{ $field }}" required>
                <option value="">Select</option>
                @foreach ($options as $o)<option @selected(old($field) === $o)>{{ $o }}</option>@endforeach
            </select>
        </label>
    @endforeach
    <label>Name on jersey<input name="jersey_name" value="{{ old('jersey_name') }}" maxlength="20"></label>
    <label>Jersey number<input type="number" name="jersey_number" value="{{ old('jersey_number') }}" min="0" max="999"></label>
    <label class="full">Player photo * (JPG, PNG or WEBP, up to 4 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
    @if ((int) $site['registration_fee'] > 0)
        <div class="full pay" style="text-align:center">
            <strong style="font-size:17px">Registration fee: &#8377;{{ $site['registration_fee'] }}</strong>
            @if (! empty($site['payment_qr']))
                @php $qrSrc = str_starts_with($site['payment_qr'], 'images/') ? asset($site['payment_qr']) : asset('storage/'.$site['payment_qr']); @endphp
                <div style="margin:10px auto">
                    <a href="{{ $qrSrc }}" download="parnera-phonepe-qr.jpg" title="Tap to save QR code" style="display:inline-block">
                        <img src="{{ $qrSrc }}" alt="PhonePe Payment QR Code" style="width:240px;max-width:100%;border-radius:12px;border:2px solid var(--gold);background:#fff;cursor:pointer">
                    </a>
                </div>
                <span style="font-size:13px">
                    Scan this QR in <strong>PhonePe / GPay</strong>, or tap <strong>Save QR</strong> &rarr; open PhonePe/GPay &rarr; <strong>Scan from Gallery</strong> to pay &#8377;{{ $site['registration_fee'] }}.
                </span>
            @endif
            @if (! empty($qrSrc))
                <div class="actions" style="justify-content:center;margin:10px 0 6px">
                    <a class="btn small gold" href="{{ $qrSrc }}" download="parnera-phonepe-qr.jpg">Save QR</a>
                </div>
            @endif
            @if ($site['upi_id'])
                <span style="font-size:12px">UPI ID: <b>{{ $site['upi_id'] }}</b> (JAYMAL BAKULBHAI PATEL)</span>
            @endif
        </div>
        <label>UPI transaction ID *<input name="payment_ref" value="{{ old('payment_ref') }}" maxlength="60" required></label>
        <label>Payment screenshot *<input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required></label>
    @endif
    <label class="full check"><input type="checkbox" name="terms" value="1" required><span>I accept the <a href="{{ route('page', 'terms') }}" target="_blank">terms and conditions</a>.</span></label>
    <button class="btn gold full">Submit Registration</button>
</form>
@endif
@endsection
