<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class JobPost extends Model {
    protected $fillable = ['recruiter_id', 'title', 'status', 'location', 'type', 'salary_min', 'salary_max', 'description', 'skills', 'published_at', 'is_suspicious', 'risk_score', 'risk_level', 'risk_reasons', 'review_status', 'model_version', 'checked_at'];
    protected $casts = ['skills' => 'array', 'published_at' => 'datetime', 'is_suspicious' => 'boolean', 'risk_reasons' => 'array', 'risk_score' => 'integer'];
    public function applications() { return $this->hasMany(Application::class); }
    public function recruiter() { return $this->belongsTo(Recruiter::class); }
    public function reports() { return $this->hasMany(JobReport::class, 'job_post_id'); }
    public function scopeOpen($q) { return $q->where('status', 'open'); }
    public function savedBy() { return $this->belongsToMany(User::class, 'saved_jobs', 'job_post_id', 'user_id')->withTimestamps(); }
}
