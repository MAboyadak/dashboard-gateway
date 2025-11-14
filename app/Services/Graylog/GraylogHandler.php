<?php

namespace App\Services\GrayLog;

class GraylogHandler
{

    public function handleLogData($context = [])
    {
        $context['trace_id'] = app('trace_id');

        $context = $this->modifyContextProperties($context);

        return $context;
    }

    private function modifyContextProperties($context)
    {
        if(isset($context['id'])) {
            $context['m-id'] = $context['id'];
            unset($context['id']);
        }

        if(isset($context['status']) AND !is_array($context['status']) AND !is_object($context['status']) ) {
            $context['status'] = (string)$context['status'];
        }

        if(isset($context['message'])) {
            $context['m-message'] = $context['message'];
            unset($context['message']);
        }
        return $context;
    }
}
