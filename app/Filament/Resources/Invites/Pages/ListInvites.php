<?php

namespace App\Filament\Resources\Invites\Pages;

use App\Filament\Resources\Invites\InviteResource;
use App\Models\Invite;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListInvites extends ListRecords
{
    protected static string $resource = InviteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')->label('New invite link')->icon('heroicon-m-user-plus')
                ->modalHeading('Invite a friend')
                ->modalDescription('They get their own wishlist, matches and Swipe, searched in their area. They never see your house, rooms or sharing.')
                ->schema([TextInput::make('label')->label('Who is it for?')->placeholder('Jen')->maxLength(80)])
                ->modalSubmitActionLabel('Make link')
                ->action(function (array $data) {
                    $invite = Invite::create(['label' => $data['label'] ?? null]);
                    $this->mountAction('showLink', ['invite' => $invite->id]);
                }),
        ];
    }

    public function showLinkAction(): Action
    {
        return Action::make('showLink')->modalHeading('Invite link ready')
            ->modalSubmitAction(false)->modalCancelActionLabel('Done')
            ->modalContent(fn (array $arguments) => view('filament.invites.link', ['url' => Invite::findOrFail($arguments['invite'])->url()]));
    }
}
