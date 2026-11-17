<?php
function log_error($message)
{
    error_log('[survey] ' . $message);
}