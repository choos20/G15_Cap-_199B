<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsaSignedLoiReview extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['authorized_at' => 'datetime', 'verified_at' => 'datetime', 'printed_copies_received_at' => 'datetime'];
    public function reviewedDocument() { return $this->belongsTo(CsaDocument::class, 'reviewed_document_id'); }
    public function signedDocument() { return $this->belongsTo(CsaDocument::class, 'signed_document_id'); }
}
