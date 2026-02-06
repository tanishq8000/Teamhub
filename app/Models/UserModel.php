<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * User Model
 */
class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = ['email', 'password_hash', 'name'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'email' => 'required|valid_email|is_unique[users.email,id,{id}]',
        'name' => 'required|min_length[2]|max_length[255]',
        'password_hash' => 'required',
    ];

    protected $validationMessages = [
        'email' => [
            'required' => 'Email is required',
            'valid_email' => 'Please provide a valid email address',
            'is_unique' => 'This email is already registered',
        ],
        'name' => [
            'required' => 'Name is required',
            'min_length' => 'Name must be at least 2 characters',
        ],
    ];

    /**
     * Find user by email
     *
     * @param string $email
     * @return array|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Create a new user with hashed password
     *
     * @param array $data
     * @return int|false
     */
    public function createUser(array $data)
    {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }

        return $this->insert($data);
    }

    /**
     * Verify user password
     *
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Get user teams
     *
     * @param int $userId
     * @return array
     */
    public function getUserTeams(int $userId): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('teams t');
        $builder->select('t.*, tm.role, tm.joined_at');
        $builder->join('team_members tm', 't.id = tm.team_id');
        $builder->where('tm.user_id', $userId);
        $builder->orderBy('t.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }
}
