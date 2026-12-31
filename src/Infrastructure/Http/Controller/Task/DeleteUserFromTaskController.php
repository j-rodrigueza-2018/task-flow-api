<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Task;

use App\Application\UseCase\Task\DeleteUserFromTaskUseCase;
use App\Infrastructure\Http\Validator\UuidValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Attributes as OA;

final class DeleteUserFromTaskController
{
    public function __construct(
        private readonly DeleteUserFromTaskUseCase $use_case,
        private readonly UuidValidator $uuid_validator
    ) {}

    #[OA\Delete(
        path: '/api/private/tasks/{id}/users/{user_id}',
        summary: 'Remove a user from a task.',
        description: 'Removes the assignment of a specific user from a task.',
        tags: ['Tasks'],
        security: [['bearerAuth' => []]]
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: 'The unique identifier of the task.',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Parameter(
        name: 'user_id',
        in: 'path',
        required: true,
        description: 'The unique identifier of the user to remove.',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'User removed from task successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'User removed from the task successfully.')
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Bad request (e.g., malformed task id).',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The task_id must be a valid UUID.')
            ]
        )
    )]
    #[OA\Response(
        response: 403,
        description: 'Permission denied.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'You do not have permission to remove users from this task.')
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Task or assignment not found.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The user is not related to this task.')
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: 'Internal server error.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Internal server error.')
            ]
        )
    )]
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $jwt_payload = $request->getAttribute('jwt_payload');

        $this->use_case->execute(
            task_id: $this->uuid_validator->validate($args['id'] ?? null, 'task_id'),
            user_id: $this->uuid_validator->validate($args['user_id'] ?? null, 'user_id'),
            requester_id: strval($jwt_payload->sub)
        );

        $response->getBody()->write(
            json_encode([
                'status' => 'success',
                'message' => 'User removed from the task successfully.'
            ])
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}
