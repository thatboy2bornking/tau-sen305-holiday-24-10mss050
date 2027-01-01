<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PostSeeder extends Seeder
{
    /**
     * Seed realistic sample blog posts.
     */
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');
        $users = User::all()->keyBy('email');

        foreach ($this->posts() as $post) {
            $slug = Str::slug($post['title']);

            // The unique slug identifies each seeded post across repeated runs.
            Post::updateOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $users[$post['author']]->id,
                    'category_id' => $categories[$post['category']]->id,
                    'title' => $post['title'],
                    'body' => $post['body'],
                    'status' => $post['status'],
                    'published_at' => $post['days_ago'] !== null
                        ? now()->subDays($post['days_ago'])
                        : null,
                ],
            );
        }
    }

    /**
     * Return the curated sample posts.
     *
     * @return list<array{
     *     title: string,
     *     author: string,
     *     category: string,
     *     status: PostStatus,
     *     days_ago: int|null,
     *     body: string
     * }>
     */
    private function posts(): array
    {
        return [
            [
                'title' => 'Understanding Cloud Computing for Modern Web Applications',
                'author' => 'adaeze.okafor@example.com',
                'category' => 'technology',
                'status' => PostStatus::Published,
                'days_ago' => 20,
                'body' => <<<'BODY'
Cloud computing allows a web application to use computing resources that are provided over the internet instead of depending entirely on a single local machine. For a student developer, the simplest way to understand the idea is to think about where the application code runs, where its database lives, and how users reach it.

Most modern applications use a shared responsibility model. The cloud provider looks after physical servers, power, and network hardware, while the development team remains responsible for the application itself. That includes keeping dependencies updated, protecting user passwords, validating every input, and making sure backups can be restored when needed.

For a small Laravel project, cloud hosting is not the first priority. A clear database design, secure authentication, and readable code matter more. Once those foundations are solid, moving the application to a cloud server becomes a routine deployment task rather than a rescue operation.
BODY,
            ],
            [
                'title' => 'What Makes Laravel a Productive PHP Framework?',
                'author' => 'tunde.balogun@example.com',
                'category' => 'technology',
                'status' => PostStatus::Published,
                'days_ago' => 14,
                'body' => <<<'BODY'
Laravel gives PHP developers a consistent set of tools for problems that appear in almost every web application. Routing, database migrations, form validation, authentication, and background jobs all follow conventions that are documented and widely understood.

One of the biggest gains comes from the Eloquent ORM. Instead of scattering SQL strings across a project, a developer describes relationships such as a post belonging to a user, and Laravel translates those relationships into clean queries. Factories and seeders also make it easy to rebuild a realistic database for testing or demonstration.

Productivity should never be confused with doing less thinking. A good Laravel developer still needs to understand HTTP, relational databases, and basic security. The framework reduces repetitive work so that more attention can be given to the quality of the actual application.
BODY,
            ],
            [
                'title' => 'A Beginner\'s Guide to API Authentication',
                'author' => 'adaeze.okafor@example.com',
                'category' => 'technology',
                'status' => PostStatus::Published,
                'days_ago' => 9,
                'body' => <<<'BODY'
An API needs a reliable way to answer a simple question: who is making this request? Authentication is the process of proving identity, while authorization decides what an authenticated user is allowed to do. Keeping those two ideas separate makes a backend easier to reason about and safer to extend.

Session authentication is convenient for a browser-based application because the server can remember a logged-in user between requests. Mobile clients and third-party services, however, often prefer a stateless token such as a JSON Web Token. With JWT authentication, the client sends a signed token with each request and the server verifies that signature before trusting the claims inside it.

Regardless of the method chosen, passwords must be hashed, tokens must be kept out of source control, and sensitive endpoints must reject unauthenticated requests. Authentication is not a feature to bolt on at the end; it should be designed alongside the routes and data model that depend on it.
BODY,
            ],
            [
                'title' => 'Cybersecurity Habits Every Student Should Practice',
                'author' => 'ibrahim.musa@example.com',
                'category' => 'technology',
                'status' => PostStatus::Draft,
                'days_ago' => null,
                'body' => <<<'BODY'
Students handle more personal data than ever: course materials, email accounts, banking details, and project repositories. Good security habits do not require expensive tools. They mostly require consistency and a willingness to slow down before clicking, sharing, or reusing a password.

A password manager is one of the simplest improvements available. It makes unique passwords practical, so a breach on one website does not immediately expose several other accounts. Multi-factor authentication adds another layer of protection, particularly for email and code hosting accounts that can be used to reset everything else.

On shared or public machines, it is also important to sign out fully, avoid saving credentials in browsers, and check that websites use HTTPS before entering personal information. When working on a project, secrets belong in environment files that are ignored by Git, never in committed source code.
BODY,
            ],
            [
                'title' => 'Five Study Habits That Improve Academic Performance',
                'author' => 'chiamaka.eze@example.com',
                'category' => 'education',
                'status' => PostStatus::Published,
                'days_ago' => 28,
                'body' => <<<'BODY'
Strong academic performance is rarely the result of one long night of reading. It is usually the outcome of small habits repeated across a semester. Planning study sessions in advance helps prevent panic, while reviewing notes shortly after each lecture makes it easier to notice gaps early.

Active recall is another habit worth developing. Instead of only rereading a chapter, try closing the book and writing down what you remember. Practice questions, short summaries, and teaching a concept to a classmate all reveal whether the material is genuinely understood.

Finally, students benefit from protecting their energy as carefully as their time. Regular sleep, short breaks, and realistic daily targets support concentration better than continuous cramming. Progress should be measured by what can be explained and applied, not simply by how many hours were spent at a desk.
BODY,
            ],
            [
                'title' => 'The Role of Continuous Assessment in Learning',
                'author' => 'funmilayo.adeyemi@example.com',
                'category' => 'education',
                'status' => PostStatus::Published,
                'days_ago' => 17,
                'body' => <<<'BODY'
Continuous assessment gives students more than one opportunity to demonstrate what they understand. Quizzes, assignments, practical exercises, and class participation create a steady picture of progress instead of relying entirely on a final examination.

For this approach to be useful, feedback must arrive while there is still time to act on it. A score alone does not teach much, but a short comment explaining where reasoning went wrong can change how a student prepares for the next task. Teachers also gain evidence about which topics need to be revisited.

Students can make the most of continuous assessment by treating each piece as a checkpoint rather than a burden. Keeping corrected work in one place and reviewing mistakes before the next test turns small assessments into a reliable study guide for the end of the semester.
BODY,
            ],
            [
                'title' => 'How to Build a Portfolio Before Graduation',
                'author' => 'tunde.balogun@example.com',
                'category' => 'career-development',
                'status' => PostStatus::Published,
                'days_ago' => 11,
                'body' => <<<'BODY'
A portfolio is most convincing when it shows how you think, not only what the finished screen looks like. Even a small project can demonstrate problem solving if it includes a clear description of the goal, the decisions made, and the obstacles encountered along the way.

Start with two or three projects that you can explain confidently from start to finish. For each one, prepare a short summary covering the problem, the main features, the tools used, and one lesson learned. If the code is public, make sure the repository has a readable README and no exposed passwords or API keys.

Quality matters more than quantity. A tidy collection of well-understood projects gives an interviewer something specific to discuss. It also helps you notice which parts of development you enjoy most, which can guide the direction of your first job search.
BODY,
            ],
            [
                'title' => 'Preparing for Your First Technical Interview',
                'author' => 'david.osei@example.com',
                'category' => 'career-development',
                'status' => PostStatus::Published,
                'days_ago' => 6,
                'body' => <<<'BODY'
Technical interviews are not only tests of memorised definitions. Employers usually want to see how a candidate approaches an unfamiliar problem, asks clarifying questions, and explains their reasoning. Practising aloud with a friend is one of the most effective ways to prepare.

Review the fundamentals you listed on your CV, especially the languages, frameworks, and database concepts you claim to know. Be ready to discuss one project in detail, including a trade-off you made and something you would improve if you had more time. Honest reflection is more impressive than claiming that every decision was perfect.

On the day of the interview, slow down before coding or answering. Restating the problem in your own words and checking assumptions can prevent wasted effort. If you do not know something, say so clearly and describe how you would find out.
BODY,
            ],
            [
                'title' => 'Writing a Literature Review Without Losing Focus',
                'author' => 'chiamaka.eze@example.com',
                'category' => 'research-innovation',
                'status' => PostStatus::Published,
                'days_ago' => 32,
                'body' => <<<'BODY'
A literature review is not a pile of summaries placed one after another. Its purpose is to show what is already known about a question, where researchers disagree, and which gap your own work will address. That clear purpose should guide every source you keep.

Begin by defining the question and the boundaries of the search. Record keywords, databases, and inclusion criteria so the process can be explained later. As you read, organise notes by theme or debate rather than by author. This makes it much easier to write paragraphs that compare ideas instead of listing references.

Citation tools help, but they do not replace careful reading. Keep accurate page numbers and direct quotations while the source is still open. A focused review of twenty relevant sources is generally more valuable than a rushed collection of a hundred loosely connected papers.
BODY,
            ],
            [
                'title' => 'Turning Classroom Projects into Research Papers',
                'author' => 'funmilayo.adeyemi@example.com',
                'category' => 'research-innovation',
                'status' => PostStatus::Draft,
                'days_ago' => null,
                'body' => <<<'BODY'
Many good research questions begin as ordinary course assignments. A class project becomes a potential paper when the problem is narrowed, the method is described clearly, and the results are connected to existing literature.

The first step is to ask what contribution the work can make. It may be a new application of an existing method, a comparison of two approaches, or a careful analysis of a local problem. The claim should be modest enough to be supported by the evidence the project can realistically produce.

Next, revisit the project report as a reader rather than a student. Explain why the method was chosen, acknowledge limitations, and present results without exaggeration. A supervisor or lecturer can then give more useful feedback because the idea, evidence, and conclusion are aligned.
BODY,
            ],
            [
                'title' => 'Making the Most of University Orientation Week',
                'author' => 'david.osei@example.com',
                'category' => 'campus-life',
                'status' => PostStatus::Published,
                'days_ago' => 45,
                'body' => <<<'BODY'
Orientation week can feel overwhelming because so much information arrives at once. Important locations, academic rules, support services, and social activities all compete for attention. A simple notebook or phone note for questions and deadlines makes the week much easier to manage.

Beyond finding lecture halls, orientation is a good time to learn how the university communicates. Check the student portal, departmental notice boards, and official channels regularly. Ask clear questions when something about registration, fees, or course requirements is unclear, and write down the answer.

It is also worth introducing yourself to a few classmates and one or two staff members. These small connections make it easier to ask for help later. Orientation is not a race to attend everything; choosing a manageable number of activities leaves room to rest and settle in.
BODY,
            ],
            [
                'title' => 'Balancing Part-Time Work with Full-Time Study',
                'author' => 'adaeze.okafor@example.com',
                'category' => 'campus-life',
                'status' => PostStatus::Published,
                'days_ago' => 23,
                'body' => <<<'BODY'
Working while studying can provide valuable experience and income, but it also demands careful planning. The first step is to understand how many hours are genuinely available after lectures, travel, assignments, and rest have been accounted for.

A weekly plan helps make those limits visible. Put fixed commitments such as classes and shifts on the calendar first, then protect blocks for study and recovery. Having a plan also makes it easier to negotiate shifts or warn an employer in advance when examinations are approaching.

Communication is essential. Lecturers and supervisors can offer better support when they know about competing demands early. If work begins to affect attendance or health, the situation should be reviewed honestly rather than ignored until it becomes a crisis.
BODY,
            ],
            [
                'title' => 'Simple Ways to Protect Your Mental Health During Exams',
                'author' => 'funmilayo.adeyemi@example.com',
                'category' => 'health-wellness',
                'status' => PostStatus::Published,
                'days_ago' => 8,
                'body' => <<<'BODY'
Examination periods can create pressure that feels constant. Protecting mental health during this time does not mean avoiding study; it means making sure the body and mind have enough support to keep working steadily.

Start with basics that are easy to neglect: regular meals, drinking water, movement, and a consistent sleep schedule. Break revision into manageable sessions with short breaks. A twenty-minute walk or a few minutes away from screens can restore concentration better than forcing another unproductive hour.

It also helps to separate what can be controlled from what cannot. Focus on preparing one topic at a time and asking for help early. If anxiety, low mood, or exhaustion persists and begins to interfere with daily life, speak with a university counsellor, a trusted staff member, or a health professional.
BODY,
            ],
            [
                'title' => 'Why Sleep Matters More Than Cramming',
                'author' => 'ibrahim.musa@example.com',
                'category' => 'health-wellness',
                'status' => PostStatus::Published,
                'days_ago' => 19,
                'body' => <<<'BODY'
Staying up all night before an examination often feels productive, but the effect is usually temporary. Sleep supports attention, memory, and the ability to apply what has been learned. Trading it away can make familiar material harder to recall when it matters most.

Students who study late can still improve their routine by planning backward from the exam date. Spacing review sessions across several days gives the brain time to consolidate information. A final light review the night before is more useful than trying to learn an entire course in one sitting.

Good sleep habits are not a reward for finishing all the work. They are part of the work. A regular bedtime, less screen time in the final hour before sleep, and a quiet sleeping space all contribute to steadier performance during the semester.
BODY,
            ],
            [
                'title' => 'From Idea to Business Model: A Student\'s Guide',
                'author' => 'tunde.balogun@example.com',
                'category' => 'business-entrepreneurship',
                'status' => PostStatus::Published,
                'days_ago' => 26,
                'body' => <<<'BODY'
A business idea becomes more useful when it is described as a business model. Who is the customer? What specific problem is being solved? How will the customer find out about the solution, and how will money be exchanged for it? These questions turn an exciting concept into something that can be tested.

Students have a natural advantage at the testing stage because they can reach potential customers on campus. Start with conversations rather than assumptions. Ask people how they currently handle the problem, what they find frustrating, and what they would be willing to pay for. Their answers may reveal that the original idea needs to change.

A business model is not a guarantee of success, and a student venture should not require risking tuition or essential savings. Treat it as an experiment with small, affordable steps. Each test should teach something about customers, costs, or operations before the next commitment is made.
BODY,
            ],
            [
                'title' => 'Keeping Simple Records for a Small Business',
                'author' => 'chiamaka.eze@example.com',
                'category' => 'business-entrepreneurship',
                'status' => PostStatus::Draft,
                'days_ago' => null,
                'body' => <<<'BODY'
Record keeping is often postponed by small business owners because it feels like paperwork that can wait. In practice, simple records answer important questions early: is the business making a profit, which products sell best, and how much money is owed by customers?

A notebook or spreadsheet can be enough to begin. Record every sale, expense, and cash transfer on the day it happens. Keep receipts in one labelled envelope or folder, separated by month. If the business grows, these habits make it much easier to move to accounting software or work with an accountant.

Separation is equally important. A dedicated business bank account or mobile money wallet prevents personal and business money from becoming mixed. Clear records also support accurate tax compliance and give lenders or investors confidence when the business needs support.
BODY,
            ],
            [
                'title' => 'Understanding Customer Feedback for Early-Stage Startups',
                'author' => 'david.osei@example.com',
                'category' => 'business-entrepreneurship',
                'status' => PostStatus::Published,
                'days_ago' => 5,
                'body' => <<<'BODY'
Early customer feedback is valuable precisely because it is uncomfortable. A founder may hear that a product is confusing, too expensive, or solving a problem that customers do not consider urgent. Those comments are difficult to receive, but they are cheaper to learn from before significant money is spent.

Feedback should be collected in a structured way. After a short demonstration, ask what the customer understood, what they expected to happen, and what would stop them from using the service. Avoid asking leading questions that invite polite praise. A customer who describes how they use the product today is often more informative than one who says it is a nice idea.

Patterns matter more than isolated opinions. Group comments by theme and look for repeated obstacles. Then make one focused change and test again. The goal is not to follow every suggestion, but to make decisions based on evidence from real users.
BODY,
            ],
            [
                'title' => 'How Digital Storytelling Is Reshaping Local Culture',
                'author' => 'adaeze.okafor@example.com',
                'category' => 'culture-arts',
                'status' => PostStatus::Draft,
                'days_ago' => null,
                'body' => <<<'BODY'
Stories have always travelled through families, festivals, markets, and oral tradition. Digital tools now add new ways of preserving and sharing those stories. Short videos, podcasts, and interactive maps allow local histories to reach audiences far beyond the community where they began.

This access also raises questions of ownership and context. A recording made without consent can expose people or sacred practices to unwanted attention. Good digital storytelling begins with respect: explain where the material will appear, credit contributors, and allow communities to decide how their heritage is represented.

For young creators, local culture is not merely content for a trending post. It is a living conversation with real people. The strongest projects combine technical skill with patient listening and careful research, helping old stories find new audiences without losing their meaning.
BODY,
            ],
        ];
    }
}
