<?php
// src/Controller/MembershipController.php
namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

use App\Entity\User;
use App\Entity\Subscription;

class MembershipController extends AbstractController
{
    #[Route('/new_membership', name: 'new_membership', methods: ['POST'])]
    public function newMembership(Request $request,
                                    EntityManagerInterface $em,
                                    ProductRepository $productRepo,
                                    UserRepository $userRepo,
                                    SubscriptionRepository $subscriptionRepo): JsonResponse
    {
        // Get JSON data from request body
        $data = json_decode($request->getContent(), true);

        if (!$data || !is_array($data)) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }

        // - Validate email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->json(['error' => 'Invalid email address'], 400);
        }

        // - Validate date (assuming format: day-month-year)
        $date = \DateTimeImmutable::createFromFormat('d-m-Y', $data['start_date']);
        if (!$date || $date->format('d-m-Y') !== $data['start_date']) {
            return $this->json(['error' => 'Invalid start_date format, expected dd-mm-yyyy'], 400);
        }

        if ($subscriptionRepo->findOneBy(['subscriptionId' => $data['subscription_id'] ?? null])) {
            return $this->json(['error' => 'Subscription ID already exists'], 400);
        }

        // 1) Product must exist (Products.title)
        $product = $productRepo->findOneBy(['title' => $data['product_title']]);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], 404);
        }

        // 2) User by email (Users.user_email) — create if missing
        $user = $userRepo->findOneBy(['user_email' => $data['email']]);

        if (!$user) {
            $user = new User();
            $user->setUserEmail($data['email']);
            // Optional: set a name or defaults if you want
            // $user->setUserName($data['name'] ?? null);
            $em->persist($user);
        }
        
        // 3) Create Subscription (fill all relevant fields)
        $subscription = new Subscription();
        $subscription->setSubscriptionId($data['subscription_id'] ?? null);
        $subscription->setStartDate($date??null);

        // status is an int in the entity; default to 1 if not provided
        if (isset($data['status'])) {
            $subscription->setStatus((int) $data['status']);
        } else {
            $subscription->setStatus(1);
        }

        $subscription->setUser($user);
        $subscription->setProduct($product);

        $em->persist($subscription);
        $em->flush();

        return $this->json([
            'message' => 'Membership created successfully',
            'data' => $data,
        ]);
    }

    
    #[Route('/pre_cancelled_membership', name: 'pre_cancelled_membership', methods: ['POST'])]
    public function pre_cancelled_membership(Request $request,
                                        EntityManagerInterface $em,
                                        SubscriptionRepository $subscriptionRepo): JsonResponse
    {
        // Get JSON data from request body
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }

        // - Validate email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->json(['error' => 'Invalid email address'], 400);
        }
        
        $start_date = \DateTimeImmutable::createFromFormat('d-m-Y', $data['start_date']);
        if (!$start_date || $start_date->format('d-m-Y') !== $data['start_date']) {
            return $this->json(['error' => 'Invalid start_date format, expected dd-mm-yyyy'], 400);
        }

        // Find subscription by joined fields
        $qb = $subscriptionRepo->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->join('s.user', 'u')
            ->where('p.title = :title')
            ->andWhere('u.user_email = :email')
            ->andWhere('s.startDate = :startDate')
            ->andWhere('s.status = :status')
            ->setMaxResults(1)
            ->setParameter('title', $data['product_title'])
            ->setParameter('email', $data['email'])
            ->setParameter('startDate', $start_date, Types::DATE_IMMUTABLE)
            ->setParameter('status', 1);
        
        $subscription = $qb->getQuery()->getOneOrNullResult();

        if (!$subscription) {
            return $this->json(['error' => 'Subscription not found'], 404);
        }

        $subscription->setCancelDate(new \DateTimeImmutable('today'));
        $subscription->setStatus(0); // Assuming 0 means cancelled

        $em->persist($subscription);
        $em->flush();
        
        return $this->json([
            'message' => 'Membership pre-cancelled successfully',
            'data' => $data,
        ]);
    }
    
    #[Route('/cancelled_membership', name: 'cancelled_membership', methods: ['POST'])]
    public function cancelled_membership(Request $request, 
                                    EntityManagerInterface $em,
                                    SubscriptionRepository $subscriptionRepo): JsonResponse
    {
        // Get JSON data from request body
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }

        // - Validate email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->json(['error' => 'Invalid email address'], 400);
        }

        $start_date = \DateTimeImmutable::createFromFormat('d-m-Y', $data['start_date']);
        if (!$start_date || $start_date->format('d-m-Y') !== $data['start_date']) {
            return $this->json(['error' => 'Invalid start_date format, expected dd-mm-yyyy'], 400);
        }

        // - Validate date (assuming format: day-month-year)
        $end_date = \DateTimeImmutable::createFromFormat('d-m-Y', $data['end_date']);
        if (!$end_date || $end_date->format('d-m-Y') !== $data['end_date']) {
            return $this->json(['error' => 'Invalid end_date format, expected dd-mm-yyyy'], 400);
        }

        // Find subscription by joined fields
        $qb = $subscriptionRepo->createQueryBuilder('s')
            ->join('s.product', 'p')
            ->join('s.user', 'u')
            ->where('p.title = :title')
            ->andWhere('u.user_email = :email')
            ->andWhere('s.startDate = :startDate')
            ->andWhere('s.status = :status')
            ->setMaxResults(1)
            ->setParameter('title', $data['product_title'])
            ->setParameter('email', $data['email'])
            ->setParameter('startDate', $start_date, Types::DATE_IMMUTABLE)
            ->setParameter('status', 1);
        
        $subscription = $qb->getQuery()->getOneOrNullResult();

        if (!$subscription) {
            return $this->json(['error' => 'Subscription not found'], 404);
        }

        $subscription->setEndDate($end_date);
        $subscription->setStatus(0); // Assuming 0 means cancelled

        $em->persist($subscription);
        $em->flush();

        return $this->json([
            'message' => 'Membership cancelled successfully',
            'data' => $data,
        ]);
    }
}
