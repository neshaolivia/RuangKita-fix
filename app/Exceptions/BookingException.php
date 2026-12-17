<?php

namespace App\Exceptions;

use DomainException;

/** Pelanggaran aturan bisnis booking (pesan sudah ramah untuk ditampilkan ke pengguna). */
class BookingException extends DomainException
{
}
