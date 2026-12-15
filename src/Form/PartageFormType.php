<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Partage d'un fichier : on saisit l'e-mail du destinataire,
 * pour ne pas afficher la liste des utilisateurs à tout le monde.
 */
class PartageFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('email', EmailType::class, [
            'label' => 'E-mail du destinataire',
            'attr' => ['class' => 'form-control', 'data-validate' => 'email', 'autocomplete' => 'off'],
            'constraints' => [
                new NotBlank(message: 'Veuillez saisir une adresse e-mail.'),
                new Email(message: 'L\'adresse e-mail n\'est pas valide.'),
            ],
        ]);
    }
}
