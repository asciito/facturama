<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Resource;

/**
 * Facturama calls on branch offices and their series.
 */
final class BranchOffices extends Resource
{
    /**
     * Obtiene todas las sucursales de la Entidad Fiscal. The sandbox answers
     * a list of {Id, Name, Description, Address, IsDefault}; only the shape
     * was recorded.
     *
     * @return list<array<string, mixed>>
     */
    #[Endpoint('GET', '/api/branchOffice', 'BranchOffice_Get')]
    public function all(): array
    {
        /** @var list<array<string, mixed>> */
        return (array) $this->send(__FUNCTION__)->json();
    }

    /**
     * Crea una nueva sucursal. Not called in the sandbox: a branch office
     * cannot be deleted.
     *
     * @param  array{Id?: string, Name: string, Description: string, Address: array<string, mixed>}  $branchOffice
     * @return array<string, mixed>
     */
    #[Endpoint('POST', '/api/branchOffice', 'BranchOffice_Post', retry: false)]
    public function create(array $branchOffice): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $branchOffice)->json();
    }

    /**
     * Actualiza datos de una sucursal. The id goes in the query; answers 204.
     * Not called in the sandbox: it would change the test account.
     *
     * @param  array{Id?: string, Name: string, Description: string, Address: array<string, mixed>}  $branchOffice
     */
    #[Endpoint('PUT', '/api/branchOffice', 'BranchOffice_Put', query: ['id'], retry: false)]
    public function update(string $id, array $branchOffice): void
    {
        $this->send(__FUNCTION__, options: ['id' => $id, ...$branchOffice]);
    }

    /**
     * Obtiene todos las Series asociados a la Sucursal: a list of {Folio,
     * Name, Description}. The sandbox answers Folio 0 even for a serie
     * created with Folio 1.
     *
     * @return list<array<string, mixed>>
     */
    #[Endpoint('GET', '/serie/{idBranchOffice}', 'Serie_Get')]
    public function series(string $idBranchOffice): array
    {
        /** @var list<array<string, mixed>> */
        return (array) $this->send(__FUNCTION__, ['idBranchOffice' => $idBranchOffice])->json();
    }

    /**
     * Crea un nueva Serie. Facturama answers 201 (the spec says 200); a
     * repeated name is a 400 and an unknown branch office a 400, both thrown
     * as a ValidationException. The body carries IdBranchOffice too; a null
     * description or folio is left out.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('POST', '/serie/{idBranchOffice}', 'Serie_Post', retry: false)]
    public function createSerie(string $idBranchOffice, string $name, ?string $description = null, ?int $folio = null): array
    {
        $serie = array_filter(
            ['IdBranchOffice' => $idBranchOffice, 'Name' => $name, 'Description' => $description, 'Folio' => $folio],
            fn (string|int|null $value) => $value !== null,
        );

        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['idBranchOffice' => $idBranchOffice], $serie)->json();
    }

    /**
     * Elimina la Serie. Answers the deleted serie (200); deleting it again
     * is a 404, thrown as a ValidationException.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('DELETE', '/serie/{idBranchOffice}/{name}', 'Serie_Delete', retry: false)]
    public function deleteSerie(string $idBranchOffice, string $name): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['idBranchOffice' => $idBranchOffice, 'name' => $name])->json();
    }
}
