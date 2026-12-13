<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/api')]
final class AuthController extends ApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly Security $security,
    ) {
    }

    /** json_login muvaffaqiyatli bo'lsa so'rov shu yerga keladi. */
    #[Route('/login', name: 'api_login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        return $this->json(['user' => $this->me()->toArray()]);
    }

    #[Route('/logout', name: 'api_logout', methods: ['POST', 'GET'])]
    public function logout(): never
    {
        throw new \LogicException('Firewall logout orqali boshqariladi.');
    }

    #[Route('/public/me', methods: ['GET'])]
    public function current(): JsonResponse
    {
        $user = $this->getUser();

        return $this->json(['user' => $user instanceof User ? $user->toArray() : null]);
    }

    #[Route('/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $user = $this->createUser($this->input($request), 'student', 'active');
        $this->security->login($user, 'json_login', 'main');

        return $this->json(['user' => $user->toArray()], 201);
    }

    /** O'qituvchi bo'lish uchun ariza: hisob `pending` holatda yaratiladi, admin tasdiqlaydi. */
    #[Route('/teacher-application', methods: ['POST'])]
    public function teacherApplication(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $izoh = $this->str($data, 'izoh', 2000, true, 'Tajriba haqida izoh');
        $user = $this->createUser($data, 'student', 'pending');

        $this->db->insert('oqituvchi_arizalari', [
            'foydalanuvchi_id' => $user->getId(),
            'ariza_izohi' => $izoh,
            'holat' => 'pending',
        ]);

        return $this->ok(['message' => 'Arizangiz qabul qilindi. Administrator tasdiqlagach tizimga o‘qituvchi sifatida kirasiz.'], 201);
    }

    #[Route('/profile', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $user = $this->me();
        $user->setIsm($this->str($data, 'ism', 100, true, 'Ism'));
        $user->setFamiliya($this->str($data, 'familiya', 100, true, 'Familiya'));

        $new = (string) ($data['yangiParol'] ?? '');
        if ($new !== '') {
            if (!$this->hasher->isPasswordValid($user, (string) ($data['joriyParol'] ?? ''))) {
                throw new BadRequestHttpException('Joriy parol noto‘g‘ri.');
            }
            $this->assertPassword($new);
            $user->setPassword($this->hasher->hashPassword($user, $new));
        }
        $this->em->flush();

        return $this->json(['user' => $user->toArray()]);
    }

    private function createUser(array $data, string $rol, string $holat): User
    {
        $ism = $this->str($data, 'ism', 100, true, 'Ism');
        $familiya = $this->str($data, 'familiya', 100, true, 'Familiya');
        $email = mb_strtolower($this->str($data, 'email', 190, true, 'Elektron pochta'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestHttpException('Elektron pochta manzili noto‘g‘ri.');
        }
        $password = (string) ($data['password'] ?? '');
        $this->assertPassword($password);

        if ($this->users->findOneBy(['email' => $email])) {
            throw new ConflictHttpException('Bu elektron pochta bilan hisob allaqachon mavjud.');
        }

        $user = (new User())
            ->setIsm($ism)
            ->setFamiliya($familiya)
            ->setEmail($email)
            ->setRol($rol)
            ->setHolat($holat);
        $user->setPassword($this->hasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function assertPassword(string $password): void
    {
        if (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new BadRequestHttpException('Parol kamida 8 belgi bo‘lib, harf va raqam qatnashishi kerak.');
        }
    }
}
