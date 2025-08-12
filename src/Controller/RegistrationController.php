<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class RegistrationController extends AbstractController
{
    private string $mailFrom;
    public function __construct(
         readonly EmailVerifier $emailVerifier, 
         ParameterBagInterface $parameterBag
    ) {
        $this->mailFrom = $parameterBag->has('env(MAIL_FROM)')
            ? $parameterBag->get('env(MAIL_FROM)')
            : 'default@example.com';
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request,
        EntityManagerInterface $entityManager, 
        UserRepository $userRepository): Response
    {
        $userId = $request->getSession()->get('user_id');
        if ($userId) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $email = (string) $user->getUserEmail();

            if ($email === '') {
                $this->addFlash('verify_email_error', 'Email must be provided.');
                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form,
                ]);
            }

            $existingUser = $userRepository->findOneBy(['user_email' => $email]);

            // Decide which entity we’ll actually send the link for
            $targetUser = $existingUser ?? $user;

            if (!$existingUser) {
                // brand-new user: persist + flush so we get a real ID
                $entityManager->persist($targetUser);
                $entityManager->flush(); // ensures $targetUser->getId() is not null
            }

            if (!$existingUser || !$existingUser->isVerified()) {
                // send registration/verification email to either the new user
                // OR the existing-but-unverified user
                $this->emailVerifier->sendEmailConfirmation(
                    'app_verify_email',
                    $targetUser,
                    (new TemplatedEmail())
                        ->from($this->mailFrom)
                        ->to($email)
                        ->subject('Please Confirm your Email')
                        ->htmlTemplate(!$existingUser ? 
                            'registration/confirmation_register_email.html.twig' : 
                            'registration/confirmation_signin_email.html.twig'
                        )
                );
            } else {
                // existing & verified: send sign-in email if that’s your flow
                $this->emailVerifier->sendEmailConfirmation(
                    'app_verify_email',
                    $existingUser, // <— important, not $user
                    (new TemplatedEmail())
                        ->from($this->mailFrom)
                        ->to($email)
                        ->subject('Please Confirm your Email')
                        ->htmlTemplate('registration/confirmation_signin_email.html.twig')
                );
            }

            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => true]);
            }

            return $this->redirectToRoute('app_home');
        }

        if ($form->isSubmitted() && !$form->isValid() && $request->isXmlHttpRequest()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getMessage();
            }
            return $this->json(['success' => false, 'errors' => $errors]);
        }

        return $this->redirectToRoute('app_home');
    }


    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request,
            SessionInterface $session,
            UserRepository $userRepository): Response
    {
        $id = $request->query->get('id');
        if (null === $id) {
            return $this->redirectToRoute('app_home');
        }

        $user = $userRepository->find($id);

        if (null === $user) {
            return $this->redirectToRoute('app_home');
        }

        // validate email confirmation link, sets User::isVerified=true and persists
        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $exception->getReason());

            if ($request->isXmlHttpRequest()) {
                return $this->json([
                    'success' => false,
                    'error' => $exception->getReason()
                ]);
            }
            return $this->redirectToRoute('app_home');
        }

        // @TODO Change the redirect on success and handle or remove the flash message in your templates
        $this->addFlash('success', 'Your email address has been verified.');

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true]);
        }

        $session->set('user_id', $user->getId());
        $session->set('user_email', $user->getUserEmail());

        return $this->redirectToRoute('app_home');
    }

    
    #[Route('/logout', name: 'app_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->invalidate();
        return $this->redirectToRoute('app_home');
    }
}
