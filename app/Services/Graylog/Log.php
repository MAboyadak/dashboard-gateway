<?php

namespace App\Services\Graylog;

class Log
{
    public static $channel;
    public static $order = 1;

    public function __construct($channel)
    {
        self::$channel = $channel;
    }

    public static function __callStatic($method, $arguments)
    {
        $level = strtolower($method);
        $message = $arguments[0] ?? '';
        $context = $arguments[1] ?? [];
        self::log($level, $message, $context);
    }

    public static function channel($channel)
    {
        return new static($channel);
    }

    private static function log($level, $message, $context)
    {
        try {
            $context = (new GraylogHandler())->handleLogData($context);
            $context['log_order'] = self::$order;
            $channel = self::$channel ?? config('logging.channels.stack.channels');
            if (is_array($channel)) {
                \Illuminate\Support\Facades\Log::stack($channel)->$level($message, $context);
            } else {
                \Illuminate\Support\Facades\Log::channel($channel)->$level($message, $context);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::channel('daily')->error('Error logging to Graylog: ' . $e->getMessage());
        } finally {
            self::$channel = null;
            self::$order++;
        }
    }

}
