<?php

namespace App\Http\Controllers\Tariff;

use App\Http\Controllers\Controller;
use App\Mail\PaymentDocumentMail;
use App\Mail\PromocodeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function sendPromoCode(Request $request)
    {
        $request->validate([
            'promocode' => 'required|string'
        ]);

        $user = $request->user();

        Mail::to(config('mail.support_email'))->send(new PromocodeMail($user, $request->promocode));

        return response()->json([
            'success' => true,
            'message' => 'Промокод отправлен. Мы свяжемся с Вами.'
        ]);
    }

    public function sendPaymentDocument(Request $request)
    {
        $request->validate([
            'payment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240'
        ]);

        $user = $request->user();
        $file = $request->file('payment');

        Mail::to(config('mail.support_email'))->send(new PaymentDocumentMail($user, $file));

        return response()->json([
            'success' => true,
            'message' => 'Документ отправлен. Мы проверим и свяжемся с вами.'
        ]);
    }
}
