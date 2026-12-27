<?php

namespace App\Exceptions;

use RuntimeException;

/** Tawaran ditolak dengan alasan yang aman ditampilkan ke pengguna. */
class BidRejected extends RuntimeException
{
}
