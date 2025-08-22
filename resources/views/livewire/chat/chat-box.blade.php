<div {{-- x-data="{
    height: 0,
    conversationElement: document.getElementById('conversation'),
    markAsRead: null
}" x-init="height = conversationElement.scrollHeight;
$nextTick(() => conversationElement.scrollTop = height);


Echo.private('users.{{ Auth()->User()->id }}')
    .notification((notification) => {
        if (notification['type'] == 'App\\Notifications\\MessageRead' && notification['conversation_id'] == {{ $this->selectedConversation->id }}) {

            markAsRead = true;
        }
    });"
    @scroll-bottom.window="
 $nextTick(()=>
 conversationElement.scrollTop= conversationElement.scrollHeight
 );
 " --}} class="w-full overflow-hidden">

    <div class="border-b flex flex-col overflow-y-scroll grow h-full">


        {{-- header --}}
        <header class="w-full sticky inset-x-0 flex pb-[5px] pt-[5px] top-0 z-10 bg-white border-b ">

            <div class="flex w-full items-center px-2 lg:px-4 gap-2 md:gap-5">

                <a class="shrink-0 lg:hidden" href="#">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                    </svg>
                </a>


                {{-- avatar --}}


                <div class="shrink-0">
                    <x-avatar class="h-9 w-9 lg:w-11 lg:h-11" />
                </div>


                <h6 class="font-bold truncate"> {{ $selectedConversation->getReceiver()->name }} </h6>


            </div>


        </header>


        {{-- body --}}
        <main
            @scroll="
            scropTop = $el.scrollTop;

            if(scropTop <= 0){

                window.livewire.emit('loadMore');

            }
            
            "
            @update-chat-height.window="

         newHeight= $el.scrollHeight;

         oldHeight= height;
         $el.scrollTop= newHeight- oldHeight;

         height=newHeight;
     
     "
            id= "conversation"
            class="flex flex-col gap-3 p-2.5 overflow-y-auto  flex-grow overscroll-contain overflow-x-hidden w-full my-auto"
            wire:poll.2s="loadMessages">

            @if ($loadedMessages)

                @php
                    $previousMessage = null;
                @endphp

                @foreach ($loadedMessages as $key => $message)
                    @if ($key > 0)
                        @php
                            $previousMessage = $loadedMessages->get($key - 1);
                        @endphp
                    @endif

                    <div wire:key="{{ time() . $key }}" @class([
                        'max-w-[85%] md:max-w-[78%] flex w-auto gap-2 relative mt-2',
                        'ml-auto' => $message->sender_id === auth()->id(),
                    ])>


                        {{-- Avatar --}}

                        <div @class([
                            'shrink-0',
                            'invisible' => $previousMessage?->sender_id == $message->sender_id,
                            'hidden' => $message->sender_id === auth()->id(),
                        ])>

                            <x-avatar />
                        </div>
                        {{-- Message body --}}

                        <div @class([
                            'flex flex-wrap text-[15px]  rounded-xl p-2.5 flex flex-col text-black bg-[#9333ea]',
                            'rounded-bl-none border bg-[#5AEE11] border-gray-200/40 text-white' => !(
                                $message->sender_id === auth()->id()
                            ),
                            'rounded-br-none bg-purple-500/80 text-white' =>
                                $message->sender_id === auth()->id(),
                        ])>


                            <p class="whitespace-normal truncate text-sm md:text-base tracking-wide lg:tracking-normal">
                                {{ $message->body }}
                            </p>

                            <div class="ml-auto flex gap-2">
                                <p @class([
                                    'text-xs ',
                                    'text-white' => !($message->sender_id === auth()->id()),
                                    'text-white' => $message->sender_id === auth()->id(),
                                ])>

                                    {{ $message->created_at->format('g:i a') }}

                                </p>

                                {{-- message status , only show if message belongs auth --}}

                                @if ($message->sender_id === auth()->id())
                                    <div x-data="{ markAsRead: @json($message->isRead()) }">

                                        {{-- double ticks --}}

                                        <span x-cloak x-show="markAsRead" @class('text-gray-200')>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                fill="currentColor" class="bi bi-check2-all" viewBox="0 0 16 16">
                                                <path
                                                    d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0z" />
                                                <path
                                                    d="m5.354 7.146.896.897-.707.707-.897-.896a.5.5 0 1 1 .708-.708z" />
                                            </svg>
                                        </span>

                                        {{-- single ticks --}}
                                        <span x-show="!markAsRead" @class('text-gray-200')>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                fill="currentColor" class="bi bi-check2" viewBox="0 0 16 16">
                                                <path
                                                    d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z" />
                                            </svg>
                                        </span>


                                    </div>
                                @endif

                            </div>

                        </div>


                    </div>
                @endforeach
            @endif


        </main>



        {{-- send message  --}}

        <footer class="shrink-0 z-10 bg-white inset-x-0">

            <div class=" p-2 border-t">

                <form wire:submit.prevent="sendMessage" autocapitalize="off" class="w-full">
                    @csrf
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <!-- Message Input -->
                        <input type="text" wire:model.defer="messageText" wire:keydown.enter.prevent="sendMessage"
                            placeholder="Write your message here..." maxlength="1700" autocomplete="off" autofocus
                            class="col-span-11 bg-gray-100 border border-gray-300 px-3 py-2 rounded-full focus:border-purple-500 focus:ring focus:ring-purple-200 focus:outline-none">

                        <!-- Send Button -->
                        <button type="submit"
                            class="col-span-1 flex items-center justify-center w-10 h-10 bg-purple-600 hover:bg-purple-700 text-white rounded-full shadow-md transition duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor"
                                viewBox="0 0 16 16">
                                <path d="M15.964.686a.5.5 0 0 0-.65-.65L.767 5.855H.766l-.452.18a.5.5 0 0 0-.082.887l.41.26.001.002
                4.995 3.178 3.178 4.995.002.002.26.41a.5.5 0 0 0
                .886-.083zm-1.833 1.89L6.637 10.07l-.215-.338a.5.5
                0 0 0-.154-.154l-.338-.215 7.494-7.494
                1.178-.471z" />
                            </svg>
                        </button>
                    </div>

                </form>




                @error('body')
                    <p> {{ $message }} </p>
                @enderror

            </div>

        </footer>

    </div>

</div>

<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('messageSent', () => {
            const chatContainer = document.getElementById('conversation');
            if (chatContainer) {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        });
    });
</script>

{{-- <script>
    const themeToggle = document.getElementById('theme-toggle');
    const html = document.documentElement;

    // Load saved theme from localStorage
    if (localStorage.getItem('theme') === 'dark') {
        html.classList.add('dark');
    }

    themeToggle.addEventListener('click', () => {
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    });
</script> --}}

