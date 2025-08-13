<?php
// src/Controller/HomeController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use App\Form\RegistrationFormType;
use App\Entity\User;

use App\Repository\UserRepository;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]    
    public function app_home(Request $request, UserRepository $userRepository): Response
    {
        $userId = $request->getSession()->get('user_id');
        
        $user = new User();
        if ($userId) {
            $activeUser = $userRepository->find($userId);
            if ($activeUser) {
                $user = $activeUser;
            }
        }

        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        return $this->render('index.html.twig', [
            'registrationForm' => $form,
            'user_email' => $user->getUserEmail(),
        ]);
    }
}