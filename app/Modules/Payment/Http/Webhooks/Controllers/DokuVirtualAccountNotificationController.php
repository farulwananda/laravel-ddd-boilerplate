<?php

namespace App\Modules\Payment\Http\Webhooks\Controllers;

use App\Modules\Payment\Application\Actions\SettlePaymentAction;
use App\Modules\Payment\Domain\Contracts\PaymentGateway;
use App\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * DOKU SNAP virtual account payment notification. Register this URL in the DOKU dashboard.
 *
 * @see https://developers.doku.com/accept-payments/direct-api/snap/integration-guide/virtual-account/bca-virtual-account
 */
class DokuVirtualAccountNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, SettlePaymentAction $settlePayment): JsonResponse
    {
        $headers = array_map(fn (array $values): string => (string) ($values[0] ?? ''), $request->headers->all());

        if (! $gateway->hasValidNotificationSignature($request->method(), '/'.$request->path(), $headers, $request->getContent())) {
            return response()->json(['responseCode' => '4012500', 'responseMessage' => 'Unauthorized. Signature'], Response::HTTP_UNAUTHORIZED);
        }

        $payment = $settlePayment->execute(
            (string) $request->input('trxId'),
            (int) round((float) $request->input('paidAmount.value')),
        );

        if ($payment === null) {
            return response()->json(['responseCode' => '4042512', 'responseMessage' => 'Invalid Bill/Virtual Account'], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'responseCode' => '2002500',
            'responseMessage' => 'Success',
            'virtualAccountData' => [
                'partnerServiceId' => $request->input('partnerServiceId'),
                'customerNo' => $request->input('customerNo'),
                'virtualAccountNo' => $request->input('virtualAccountNo'),
                'virtualAccountName' => $request->input('virtualAccountName'),
                'paymentRequestId' => $request->input('paymentRequestId'),
                'paidAmount' => $request->input('paidAmount'),
            ],
        ]);
    }
}
