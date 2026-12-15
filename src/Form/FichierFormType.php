<?php

namespace App\Form;

use App\Service\FichierStorage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Envoi d'un fichier.
 */
class FichierFormType extends AbstractType
{
    public function __construct(private readonly FichierStorage $storage)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $extensions = array_keys(FichierStorage::TYPES);

        $builder->add('fichier', FileType::class, [
            'label' => 'Choisir un fichier',
            'attr' => ['class' => 'form-control', 'data-validate' => 'fichier', 'accept' => '.' . implode(',.', $extensions)],
            'help' => 'Formats acceptés : ' . implode(', ', $extensions) . '. Taille maximale : 2 Mo.',
            'constraints' => [
                new NotNull(message: 'Veuillez choisir un fichier valide de 2 Mo maximum.'),
                new File(
                    maxSize: '2M',
                    maxSizeMessage: 'Le fichier ne doit pas dépasser 2 Mo.',
                    disallowEmptyMessage: 'Le fichier est vide.',
                    filenameMaxLength: 255,
                    filenameTooLongMessage: 'Le nom du fichier est trop long.',
                ),
                new Callback($this->verifierType(...)),
            ],
        ]);
    }

    public function verifierType(mixed $upload, ExecutionContextInterface $context): void
    {
        if ($upload instanceof UploadedFile && $upload->isValid() && $upload->getSize() > 0 && !$this->storage->estAutorise($upload)) {
            $context->addViolation('Ce type de fichier n\'est pas autorisé.');
        }
    }
}
