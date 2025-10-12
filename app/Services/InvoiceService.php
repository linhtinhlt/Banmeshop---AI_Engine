<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\FileUploadService;
class InvoiceService
{
    protected $baseUrl = 'https://cphoadonuat.hoadon30s.vn'; //https://cphoadonuat.hoadon30s.vn/oauth/token
    protected $clientId  ;
    protected $clientSecret  ;
    protected $accessToken;
    protected $cancelToken;
    protected $lookupToken;
    public function __construct()
    {
       
        $this->clientId = env('PA_CLIENTID');
        $this->clientSecret = env('PA_CLIENTSECRET');
        $this->authenticate();
        $this->lookupauthenticate();
    }

    protected function authenticate()
    {
         $data = [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'create-invoice',
         ];

        $response = Http::asForm()->post("{$this->baseUrl}/oauth/token", [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'create-invoice',
        ]);

        $this->accessToken = $response->json('access_token');
    
        // dd($response);
       
         Log::error('PA Invoice Error'. $this->accessToken);
    }
    protected function lookupauthenticate()
    {
         

        $response = Http::asForm()->post("{$this->baseUrl}/oauth/token", [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'invoice-lookup',
        ]);

        $this->lookupToken = $response->json('access_token');
         
    }
    protected function cancelauthenticate()
    {
         

        $response = Http::asForm()->post("{$this->baseUrl}/oauth/token", [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'cancel-invoice',
        ]);

        $this->cancelToken = $response->json('access_token');
         
    }
    public function lookupInvoice(string $lookup_code)
    {
        // dd($id_attr);
        // echo '<br/>';
        // echo $this->lookupToken;
        $data   = ['matracuu'=>$lookup_code];
        $response = Http::withHeaders($this->lookupheaders())
            ->post("{$this->baseUrl}/api/invoice/lookup", $data);
        if ($response->successful()) {
            $response = json_decode($response->body(), true);
            // $hash = $response['hash'];
             
            $hash = str_replace('cpanel', 'cphoadonuat', $response['hash']) . '/pdf-download';

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->lookupToken,
            ])->get($hash);

            // Tạo file tạm từ response
            $tempFile = tempnam(sys_get_temp_dir(), 'invoice_pdf_'.uniqid());
            file_put_contents($tempFile, $response->body());
            $fileUploadService = app(FileUploadService::class);
            // Upload lên S3 bằng FileUploadService
            $s3Path = $fileUploadService->storeFile(new \Illuminate\Http\File($tempFile), 'invoices');
            // $pdfS3Url =  $fileUploadService->getFileUrl($s3Path);

            // Xóa file tạm
            unlink($tempFile);

            // dd( $s3Path);
            return  $s3Path;
        
        }
        else
        {
            Log::error('Lookup failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            return '';
        }
        
    }
    protected function headers()
    {
        return [
            'Authorization' => 'Bearer ' . $this->accessToken,
            'Content-Type' => 'application/json',
        ];
    }
 protected function lookupheaders()
    {
        return [
            'Authorization' => 'Bearer ' . $this->lookupToken,
            'Content-Type' => 'application/json',
        ];
    }
    protected function cancelheaders()
    {
        return [
            'Authorization' => 'Bearer ' . $this->cancelToken,
            'Content-Type' => 'application/json',
        ];
    }
    public function createInvoice(array $data)
    {
        $response = Http::withHeaders($this->headers())
            ->post("{$this->baseUrl}/api/invoice/create", $data);

        return $response->json();
    }

    public function updateInvoice(string $id_attr, array $data)
    {
        $data['action'] = 'update';
        $data['id_attr'] = $id_attr;

        $response = Http::withHeaders($this->headers())
            ->post("{$this->baseUrl}/api/invoice/create", $data);

        return $response->json();
    }

    public function deleteInvoice(string $id_attr)
    {
        $response = Http::withHeaders($this->headers())
            ->post("{$this->baseUrl}/api/invoice/delete", [
                'id_attr' => $id_attr,
            ]);
        // dd($response->json());
        return $response->json();
    }

    public function cancelInvoice(string $id_attr, string $reason, string $dateCancel, string $cusName = null, string $cusEmail = null)
    {
        $this->cancelauthenticate();
        $payload = [
            'id_attr' => $id_attr,
            'reason' => $reason,
            'date_cancel' => $dateCancel,
            'send' => $cusEmail ? 1 : 0,
        ];

        if ($cusEmail && $cusName) {
            $payload['cus_name'] = $cusName;
            $payload['cus_email'] = $cusEmail;
        }

        $response = Http::withHeaders($this->cancelheaders())
            ->post("{$this->baseUrl}/api/invoice/cancel", $payload);

        // dd($this->cancelToken,$response->json());
        return $response->json();
    }
    public function replaceInvoice(string $referenceId, array $newInvoiceData)
{
    $newInvoiceData['action'] = 'replace';
    $newInvoiceData['reference_id'] = $referenceId;

    $response = Http::withHeaders($this->headers())
        ->post("{$this->baseUrl}/api/invoice/create", $newInvoiceData);

    return $response->json();
}
}

