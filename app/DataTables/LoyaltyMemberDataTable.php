<?php

namespace App\DataTables;

use App\Models\LoyaltyMember;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class LoyaltyMemberDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder<LoyaltyMember> $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {

        return (new EloquentDataTable($query))
            ->addColumn('action', function ($row) {

                return '
                    <form action="'.route('send.offer').'" method="POST">
                        '.csrf_field().'

                        <input type="hidden" name="loyalty_member_id" value="'.$row->id.'">
                        
                        <button type="submit" class="btn btn-sm btn-info">
                            Send Retention Offer
                        </button>
                    </form>
                ';
            })
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     *
     * @return QueryBuilder<LoyaltyMember>
     */
    public function query(LoyaltyMember $model): QueryBuilder
    {
        return $model->newQuery()
            ->whereIn('tier', ['Gold', 'Platinum'])
            ->orderBy('churned', 'desc')
            ->limit(50);
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('loyaltymember-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->orderBy(1)
                    ->selectStyleSingle()
                    ->buttons([
                        Button::make('excel'),
                        Button::make('csv'),
                        Button::make('pdf'),
                        Button::make('print'),
                        Button::make('reset'),
                        Button::make('reload')
                    ]);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::make('id'),
            Column::make('tier'),
            Column::make('tenure_months'),
            Column::make('visits_30d'),
            Column::make('spend_30d'),
            Column::make('last_visit_at'),
            Column::make('churned'),
            Column::make('created_at'),
            Column::make('updated_at'),
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center')
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'LoyaltyMember_' . date('YmdHis');
    }
}
