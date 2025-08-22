<?php

namespace App\Livewire\Chat;

use App\Models\Message;
use App\Models\Conversation;
use App\Notifications\MessageRead;
use App\Notifications\MessageSent;
use Livewire\Component;

class ChatBox extends Component
{

    public $selectedConversation;
    // public $body;

    public $messageText;
    public $loadedMessages;
    public $paginate_var = 10;

     protected $listeners = [
        'loadMore'
    ];

    public function getListeners()
    {

        $auth_id = auth()->user()->id;

        return [

            'loadMore',
            "echo-private:users.{$auth_id},.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated" => 'broadcastedNotifications'

        ];
    }


    public function broadcastedNotifications($event)
    {


        if ($event['type'] == MessageSent::class) {

            if ($event['conversation_id'] == $this->selectedConversation->id) {

                $this->dispatchBrowserEvent('scroll-bottom');

                $newMessage = Message::find($event['message_id']);


                #push message
                $this->loadedMessages->push($newMessage);


                #mark as read
                $newMessage->read_at = now();
                $newMessage->save();

                #broadcast 
                $this->selectedConversation->getReceiver()
                    ->notify(new MessageRead($this->selectedConversation->id));
            }
        }
    }



    public function loadMore(): void
    {

        // dd('detected');
        //increment 
        $this->paginate_var += 10;

        //call loadMessages()

        $this->loadMessages();


        //update the chat height 
        $this->dispatchBrowserEvent('update-chat-height');
    }

    public function loadMessages()
    {
        $count = Message::where('conversation_id', $this->selectedConversation->id)->count();

        $this->loadedMessages = Message::where('conversation_id', $this->selectedConversation->id)
            ->orderBy('created_at', 'asc')
            ->skip($count - $this->paginate_var)
            ->take($this->paginate_var)
            ->get();
    }

    public function sendMessage()
    {
        $this->validate([
            'messageText' => 'required|string'
        ]);

        $createdMessage = Message::create([
            'conversation_id' => $this->selectedConversation->id,
            'sender_id' => auth()->id(),
            'receiver_id' => $this->selectedConversation->getReceiver()->id,
            'body' => $this->messageText
        ]);

        #scroll to bottom

        // $this->dispatchBrowserEvent('scroll-bottom');

        // Clear input field
        $this->reset('messageText');

        // Push the new message into the list so UI updates immediately
        $this->loadedMessages->push($createdMessage);

        //  #push the message
        // $this->loadedMessages->push($createdMessage);


        //update conversation model
        $this->selectedConversation->updated_at = now();
        $this->selectedConversation->save();

        #refresh chatlist
        // In ChatBox.php
        $this->dispatch('refresh')->to(\App\Livewire\Chat\ChatList::class);

        #broadcast

        $this->selectedConversation->getReceiver()
            ->notify(new MessageSent(
                Auth()->User(),
                $createdMessage,
                $this->selectedConversation,
                $this->selectedConversation->getReceiver()->id

            ));
    }



    public function mount()
    {
        $this->loadMessages();
    }

    public function render()
    {
        return view('livewire.chat.chat-box');
    }
}
