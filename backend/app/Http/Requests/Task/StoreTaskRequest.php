<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'status' => ['sometimes', Rule::in(['pendiente', 'en_progreso', 'en_revision', 'completada'])],
            'priority' => ['required', Rule::in(['baja', 'media', 'alta', 'crítica'])],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título de la tarea es obligatorio.',
            'title.max' => 'El título no puede superar los 200 caracteres.',
            'status.in' => 'El estado seleccionado no es válido.',
            'priority.required' => 'La prioridad de la tarea es obligatoria.',
            'priority.in' => 'La prioridad debe ser baja, media, alta o crítica.',
            'project_id.required' => 'Debe asociar la tarea a un proyecto.',
            'project_id.exists' => 'El proyecto seleccionado no existe.',
            'assigned_to.exists' => 'El usuario asignado no existe.',
            'due_date.date' => 'La fecha de vencimiento debe tener un formato de fecha válido.',
        ];
    }
}