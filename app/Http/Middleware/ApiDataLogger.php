<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\File;
use App\Services\Graylog\Log;
use Exception;

class ApiDataLogger
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        return $next($request);
    }

    /**
     * Handle tasks after the response has been sent to the browser.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Http\Response  $response
     * @return void
     */
    public function terminate($request, $response)
    {
        $start_time = constant('LARAVEL_START');
        $end_time   = microtime(true);
        $filename   = 'api_data_logger_' . date('Y-m-d') . '.log';


        // removing the sibling server as security wise.
        $headers = $request->header();
        unset($headers['sibling-server-api-key']);

        $data  = 'URL: '        . $request->fullUrl() . "\n";
        $data .= 'Duration: '   . number_format($end_time - $start_time,3). " seconds\n";
        $data .= 'IP Address: ' . $request->ip() . "\n";
        $data .= 'Method: '     . $request->method() . "\n";
        $data .= 'Time: '       . gmdate("F j, Y, g:i a") . "\n";
        $data .= 'API Start: '  . gmdate('Y-m-d H:i:s.u', $start_time) . "\n";
        $data .= 'API End: '    . gmdate('Y-m-d H:i:s.u', $end_time) . "\n";
        $data .= 'Headers: '    . json_encode( $request->header()) . "\n";
        $data .= 'Input: '      . $request->getContent() . "\n";

        if(method_exists($response, 'status')) {
            $data.= 'Status: '  . $response->status() . "\n";
        }

        if(method_exists($response, 'getContent')) {
            $data.= 'Output: '  . substr($response->getContent(), 0, 2000) . "\n";
        }

        $context = ['curl' => $this->generateCurlCommand($request)];

        Log::channel('apis-gelf')::info($data, $context);
        File::append(storage_path('logs' . DIRECTORY_SEPARATOR . $filename), $data. "\n" . str_repeat("=", 20) . "\n\n");
    }

    private function generateCurlCommand($request)
    {
        try {
            $curl = "curl -X {$request->method()} '{$request->fullUrl()}'";
            $headers = $request->headers->all();
            $body = $request->getContent();

            foreach ($headers as $name => $values) {
                // Skip sensitive headers
                if (in_array(strtolower($name), ['cookie', 'host', 'sibling-server-api-key'])) {
                    continue;
                }

                foreach ($values as $value) {
                    if (!$value) {
                        continue;
                    }
                    $curl .= " -H '{$name}: {$value}'";
                }
            }

            if (!empty($body)) {
                if ($this->isJson($body)) {
                    $curl .= " -d '" . $body . "'";
                } else {
                    $curl .= " -d \"" . str_replace('"', '\"', $body) . "\"";
                }
            }

            if (strlen($curl) > 2000) {
                return "Too long (Removed)";
            }

            return $curl;
        } catch (Exception $e) {
            Log::info("ApiDataLogger generateCurl exception", ['message' => $e->getMessage(), "file" => $e->getFile(), "line" => $e->getLine()]);
        }
    }

    private function isJson($string)
    {
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }
}
