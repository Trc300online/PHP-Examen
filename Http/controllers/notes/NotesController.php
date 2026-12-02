<?php

namespace Http\controllers\notes;

use Core\DAO\NotesDAO;
use Core\Validator;
use Core\Factory\DAOFactory;

class NotesController
{

    private NotesDAO $notesDAO;

    public function __construct() {
        $this->notesDAO = DAOFactory::createNotesDAO();
    }

    function currentUserId(): ?int
    {
        $userId = $this->notesDAO->getUserIdByEmail(
            $_SESSION['user']['email'] ?? ''
        );

        authorize($userId !== null, 403);

        return $userId;
    }

    function authorizeNote($note)
    {
        authorize(
            $note && (int) $note['user_id'] === $this->currentUserId()
        );
    }

    function index()
    {
        $notes = $this->notesDAO->getAllByUser(
            $this->currentUserId()
        );

        view('notes/index.view.php', [
            'heading' => 'My Notes',
            'notes' => $notes
        ]);
    }

    function show()
    {
        $note = $this->notesDAO->findById($_GET['id'] ?? 0);

        $this->authorizeNote($note);

        view('notes/show.view.php', [
            'heading' => 'Note',
            'note' => $note
        ]);
    }

    function create()
    {
        view("notes/create.view.php", [
            'heading' => 'Create Note',
            'errors' => []
        ]);
    }

    function store()
    {
        $body = $_POST["body"] ?? "";

        $errors = [];

        if (!Validator::string($body, 1, 1000)) {
            $errors['body'] = "A body of no more than 1000 characters is required";
        }

        if (!empty($errors)) {
            return view("notes/create.view.php", [
                'heading' => 'Create Note',
                'errors' => $errors
            ]);
        }

        $this->notesDAO->create($body, $this->currentUserId());

        redirect("/notes");
    }

    function edit()
    {
        $note = $this->notesDAO->findById($_GET['id'] ?? 0);

        $this->authorizeNote($note);

        view("notes/edit.view.php", [
            'heading' => 'Edit Note',
            'errors' => [],
            'note' => $note
        ]);
    }

    function update()
    {
        $note = $this->notesDAO->findById($_POST['id'] ?? 0);

        $this->authorizeNote($note);

        $body = $_POST["body"] ?? "";

        $errors = [];

        if (!Validator::string($body, 1, 1000)) {
            $errors['body'] = "A body of no more than 1000 characters is required";
        }

        if (!empty($errors)) {
            return view("notes/edit.view.php", [
                'heading' => 'Edit Note',
                'errors' => $errors,
                'note' => $note
            ]);
        }

        $this->notesDAO->update($note['id'], $body);

        redirect("/notes");
    }

    function destroy()
    {
        $note = $this->notesDAO->findById($_POST['id'] ?? 0);

        $this->authorizeNote($note);

        $this->notesDAO->delete($note['id']);

        redirect("/notes");
    }
}