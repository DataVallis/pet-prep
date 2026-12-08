<?php

namespace App\Services\AdminMcp;

use RuntimeException;

/** An expected tool failure (e.g. "pet 12 not found") — returned to Claude as an error result. */
class ToolFailure extends RuntimeException {}
