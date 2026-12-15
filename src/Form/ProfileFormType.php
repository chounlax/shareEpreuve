<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Modification de son propre profil : volontairement sans e-mail, rôles ni statut.
 * Symfony refuse tout champ en trop (ex. roles) envoyé par un utilisateur malveillant.
 */
class ProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'attr' => ['data-validate' => 'prenom']])
            ->add('nom', TextType::class, ['label' => 'Nom', 'attr' => ['data-validate' => 'nom']])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'attr' => ['data-validate' => 'adresse']])
            ->add('codePostal', TextType::class, ['label' => 'Code postal', 'attr' => ['data-validate' => 'codePostal']])
            ->add('ville', TextType::class, ['label' => 'Ville', 'attr' => ['data-validate' => 'ville']])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}