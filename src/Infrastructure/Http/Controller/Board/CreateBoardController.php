<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Board;

use App\Application\UseCase\Board\CreateBoardUseCase;
use App\Domain\Entity\Board;
use App\Infrastructure\Http\Validator\StringValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Attributes as OA;

final class CreateBoardController
{
    public function __construct(
        private readonly CreateBoardUseCase $use_case,
        private readonly StringValidator $string_validator
    ) {}

    #[OA\Post(
        path: '/api/private/boards',
        summary: 'Create a new board.',
        description: 'Creates a new board and assigns the requester as its owner.',
        tags: ['Boards'],
        security: [['bearerAuth' => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(
                    property: 'name',
                    type: 'string',
                    example: 'Project Management Board',
                    description: 'The name of the board.'
                ),
                new OA\Property(
                    property: 'description',
                    type: 'string',
                    nullable: true,
                    example: 'This board is used for managing project tasks and milestones.',
                    description: 'Optional details for the board.'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'Board created successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'Board created successfully.'),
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
        response: 500,
        description: 'Internal server error.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Internal server error.')
            ]
        )
    )]
    public function __invoke(Request $request, Response $response): Response
    {
        $jwt_payload = $request->getAttribute('jwt_payload');
        $data = $request->getParsedBody();

        $board = $this->use_case->execute(
            requester_id: strval($jwt_payload->sub),
            name: $this->string_validator->validate($data['name'] ?? '', 'name'),
            description: isset($data['description']) ? $this->string_validator->validate($data['description'], 'description') : null
        );

        $payload = json_encode([
            'status' => 'success',
            'message' => 'Board created successfully.',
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
            ->withStatus(201);
    }
}
