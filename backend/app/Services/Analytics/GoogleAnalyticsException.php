<?php

namespace App\Services\Analytics;

use RuntimeException;

/** Google Analytics is not configured, refused the request or did not answer. The message never holds a secret. */
class GoogleAnalyticsException extends RuntimeException {}
