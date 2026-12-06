<?php
declare(strict_types=1);

namespace CareerPulse\Models;

/** Candidature d'un étudiant à une offre (table applications, jointe à users et offers). */
final class ApplicationModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $username = '';
    private string $email = '';
    private int $offerId = 0;
    private string $offerTitle = '';
    private string $company = '';
    private string $typeName = '';
    private string $coverLetter = '';
    private string $cvFile = '';
    private string $cvOriginalName = '';
    private string $status = 'Envoyée';
    private string $nextInterviewAt = '';
    private string $createdAt = '';
    private string $updatedAt = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getOfferId(): int { return $this->offerId; }
    public function getOfferTitle(): string { return $this->offerTitle; }
    public function getCompany(): string { return $this->company; }
    public function getTypeName(): string { return $this->typeName; }
    public function getCoverLetter(): string { return $this->coverLetter; }
    public function getCvFile(): string { return $this->cvFile; }
    public function getCvOriginalName(): string { return $this->cvOriginalName; }
    public function hasCv(): bool { return $this->cvFile !== ''; }
    public function getStatus(): string { return $this->status; }
    /** Date du prochain entretien à venir (chaîne SQL) ou chaîne vide. */
    public function getNextInterviewAt(): string { return $this->nextInterviewAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setUsername(string $username): void { $this->username = $username; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setOfferId(int $offerId): void { $this->offerId = $offerId; }
    public function setOfferTitle(string $offerTitle): void { $this->offerTitle = $offerTitle; }
    public function setCompany(string $company): void { $this->company = $company; }
    public function setTypeName(string $typeName): void { $this->typeName = $typeName; }
    public function setCoverLetter(string $coverLetter): void { $this->coverLetter = $coverLetter; }
    public function setCvFile(string $cvFile): void { $this->cvFile = $cvFile; }
    public function setCvOriginalName(string $cvOriginalName): void { $this->cvOriginalName = $cvOriginalName; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setNextInterviewAt(string $nextInterviewAt): void { $this->nextInterviewAt = $nextInterviewAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }

    /** Convertit une ligne PDO en objet métier. */
    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setUserId((int) ($row['user_id'] ?? 0));
        $m->setUsername((string) ($row['username'] ?? ''));
        $m->setEmail((string) ($row['email'] ?? ''));
        $m->setOfferId((int) ($row['offer_id'] ?? 0));
        $m->setOfferTitle((string) ($row['offer_title'] ?? ''));
        $m->setCompany((string) ($row['company'] ?? ''));
        $m->setTypeName((string) ($row['type_name'] ?? ''));
        $m->setCoverLetter((string) ($row['cover_letter'] ?? ''));
        $m->setCvFile((string) ($row['cv_file'] ?? ''));
        $m->setCvOriginalName((string) ($row['cv_original_name'] ?? ''));
        $m->setStatus((string) ($row['status'] ?? 'Envoyée'));
        $m->setNextInterviewAt((string) ($row['next_interview_at'] ?? ''));
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        $m->setUpdatedAt((string) ($row['updated_at'] ?? ''));

        return $m;
    }
}
