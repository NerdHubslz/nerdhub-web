<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Hero / Intro Section -->
            <section class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 sm:p-12 mb-12 flex flex-col md:flex-row items-center gap-8 border border-gray-100 dark:border-gray-700">
                <div class="w-full md:w-1/3 flex justify-center">
                    <img src="{{ asset('images/logos/atletica.png') }}" alt="Logo da Atlética Chronos" class="mx-auto h-56 w-56 object-contain drop-shadow-md">
                </div>
                <div class="w-full md:w-2/3 text-center md:text-left">
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white mb-4 underline decoration-brand-blue underline-offset-8">
                        Nossa Atlética Chronos
                    </h1>
                    <p class="text-base sm:text-lg leading-relaxed text-gray-600 dark:text-gray-300">
                        Bem-vindo à página da nossa atlética! Aqui, promovemos a integração, o espírito esportivo e uma vida saudável para todos os estudantes do curso de Ciência da Computação da Estácio São Luís. Junte-se a nós e faça parte dessa família!
                    </p>
                </div>
            </section>

            <!-- Membros Section -->
            <section>
                <div class="text-center mb-10">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white underline decoration-brand-green underline-offset-8">
                        Nossos Membros
                    </h2>
                </div>

                @if($members->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                        @foreach($members as $member)
                            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md hover:shadow-xl p-6 text-center flex flex-col items-center border border-gray-100 dark:border-gray-700 transition-transform duration-300 hover:-translate-y-1">
                                <img 
                                    src="{{ $member->avatar ? asset('storage/' . $member->avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($member->name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                    alt="Foto de {{ $member->name }}" 
                                    class="w-36 h-36 rounded-full mx-auto mb-4 object-cover border-4 border-brand-blue/20 dark:border-brand-green/20"
                                >
                                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-1">
                                    {{ $member->name }} {{ $member->last_name }}
                                </h3>
                                <p class="text-sm font-medium text-brand-blue dark:text-brand-green mb-4">
                                    {{ $member->position ?? 'Membro' }}
                                </p>
                                @if($member->bio)
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 line-clamp-2">
                                        {{ $member->bio }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-12">
                        {{ $members->links() }}
                    </div>
                @else
                    <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm">
                        <svg class="w-16 h-16 text-gray-400 dark:text-gray-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <p class="text-gray-500 dark:text-gray-400 text-lg">Nenhum membro da atlética foi cadastrado ainda.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
