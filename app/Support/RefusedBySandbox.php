<?php

namespace App\Support;

use RuntimeException;

/**
 * Amazon SES refused an email because the AWS account is still in its sandbox.
 */
class RefusedBySandbox extends RuntimeException {}
