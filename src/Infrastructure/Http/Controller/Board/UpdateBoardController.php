<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Board;

use App\Application\UseCase\Board\UpdateBoardUseCase;
use App\Domain\Entity\Board;
use App\Infrastructure\Http\Validator\StringValidator;
use App\Infrastructure\Http\Validator\UuidValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Attributes as OA;

final class UpdateBoardController
{
    public function __construct(
        private readonly UpdateBoardUseCase $use_case,
        private readonly StringValidator $string_validator,
        private readonly UuidValidator $uuid_validator
    ) {}

    #[OA\Patch(
        path: '/api/private/boards/{id}',
        summary: 'Update an existing board.',
        description: 'Updates the name and/or description of a specific board. Requires ADMIN or OWNER privileges.',
        tags: ['Boards'],
        security: [['bearerAuth' => []]]
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: 'The unique identifier of the board.',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\RequestBody(
        required: false,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'name',
                    type: 'string',
                    example: 'Updated Project Board',
                    description: 'The new name of the board.'
                ),
                new OA\Property(
                    property: 'description',
                    type: 'string',
                    nullable: true,
                    example: 'Updated description with new milestones.',
                    description: 'The new description of the board.'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Board updated successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'Board updated successfully.'),
                new OA\Property(property: 'data', ref: Board::class)
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Bad request or validation error.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The name must be between 10 and 255 characters long.')
            ]
        )
    )]
    #[OA\Response(
        response: 403,
        description: 'Permission denied.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Requester does not have permission to update this board.')
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Board not found.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Board not found.')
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
    public function __invoke(Request $request, Response $response, array $args)
    {
        $jwt_payload = $request->getAttribute('jwt_payload');
        $request_data = (array) $request->getParsedBody();

        $board = $this->use_case->execute(
            board_id: $this->uuid_validator->validate($args['id'] ?? null, 'board_id'),
            requester_id: strval($jwt_payload->sub),
            name: array_key_exists('name', $request_data) ? $this->string_validator->validate($request_data['name'] ?? '', 'name') : null,
            description: array_key_exists('description', $request_data) ? $this->string_validator->validate($request_data['description'] ?? '', 'description') : null
        );

        $payload = json_encode([
            'status' => 'success',
            'message' => 'Board updated successfully.',
            'data' => [
                'id' => $board->getId(),
                'name' => $board->getName(),
                'description' => $board->getDescription(),
                'created_at' => $board->getCreatedAt()->format('Y-m-d H:i:s'),
                'updated_at' => $board->getUpdatedAt()->format('Y-m-d H:i:s')
            ]
        ]);

        $response->getBody()->write($payload);

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}
